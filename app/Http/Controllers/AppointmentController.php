<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Support\Ai\Advisor;
use App\Support\Notify;
use App\Support\Slots;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(array_keys(Appointment::STATUSES))],
            'doctor_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $appointments = Appointment::with('patient', 'doctor', 'clinic')
            ->when($filters['date'] ?? null, fn ($q, $v) => $q->whereDate('date', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['doctor_id'] ?? null, fn ($q, $v) => $q->where('doctor_id', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->whereHas('patient', fn ($p) => $p->where(
                fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")
            )))
            ->orderByDesc('date')->orderBy('time')
            ->paginate(20)
            ->withQueryString();

        $doctors = User::doctors()->get();

        $upcoming = $appointments->getCollection()->filter(fn ($a) => in_array($a->status, ['pending', 'booked']) && $a->date->gte(today()));
        $risks = Advisor::scores($upcoming);

        return view('appointments.index', compact('appointments', 'doctors', 'risks'));
    }

    public function create(Request $request)
    {
        return $this->form($request, new Appointment(['patient_id' => $request->integer('patient_id') ?: null]));
    }

    public function store(Request $request)
    {
        $this->save($request, new Appointment(['status' => 'booked', 'source' => 'reception']));

        return redirect()->route('appointments.index')->with('success', 'تم حجز الموعد.');
    }

    public function edit(Request $request, Appointment $appointment)
    {
        $this->ensureStatus($appointment, 'pending', 'booked');

        return $this->form($request, $appointment);
    }

    public function update(Request $request, Appointment $appointment)
    {
        $this->ensureStatus($appointment, 'pending', 'booked');
        $this->save($request, $appointment);

        return redirect()->route('appointments.index')->with('success', 'تم تعديل الموعد.');
    }

    public function destroy(Appointment $appointment)
    {
        $this->ensureStatus($appointment, 'pending', 'booked', 'cancelled');
        if ($appointment->invoices()->exists()) {
            return back()->with('error', 'لا يمكن حذف موعد له فاتورة.');
        }
        $appointment->delete();

        return back()->with('success', 'تم حذف الموعد.');
    }

    /** عرض أسبوعي (السبت - الجمعة) */
    public function calendar(Request $request)
    {
        $filters = $request->validate(['week' => ['nullable', 'date_format:Y-m-d'], 'doctor_id' => ['nullable', 'integer']]);
        $start = \Carbon\Carbon::parse($filters['week'] ?? today())->startOfWeek(\Carbon\Carbon::SATURDAY);

        $days = Appointment::with('patient', 'doctor')
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $start->copy()->addDays(6))
            ->where('status', '!=', 'cancelled')
            ->when($filters['doctor_id'] ?? null, fn ($q, $v) => $q->where('doctor_id', $v))
            ->orderBy('time')
            ->get()
            ->groupBy(fn ($a) => $a->date->format('Y-m-d'));

        return view('appointments.calendar', ['start' => $start, 'days' => $days, 'doctors' => User::doctors()->get()]);
    }

    /** تأكيد طلب الحجز عن بعد */
    public function confirm(Appointment $appointment)
    {
        $this->ensureStatus($appointment, 'pending');
        $appointment->update(['status' => 'booked']);

        return back()->with('success', 'تم تأكيد الموعد.');
    }

    /** وصول المريض: يوضع في الانتظار */
    public function arrive(Appointment $appointment)
    {
        $this->ensureStatus($appointment, 'booked', 'no_show'); // الوصول المتأخر
        abort_unless($appointment->date->isToday(), 422, 'يمكن تسجيل الوصول في يوم الموعد فقط.');
        $number = DB::transaction(function () use ($appointment) {
            $number = 1 + (int) Appointment::whereDate('date', today())->lockForUpdate()->max('queue_number');
            $appointment->update(['status' => 'waiting', 'arrived_at' => now(), 'queue_number' => $number]);

            return $number;
        });
        Notify::users([$appointment->doctor_id], "وصل المريض {$appointment->patient->name}", route('queue', [], false));

        return back()->with('success', "تم تسجيل وصول المريض. رقم الدور: $number");
    }

    public function cancel(Appointment $appointment)
    {
        $this->ensureStatus($appointment, 'pending', 'booked', 'waiting');
        if ($appointment->invoices()->where('status', '!=', 'cancelled')->exists()) {
            return back()->with('error', 'للموعد فاتورة، ألغِ الفاتورة أولاً.');
        }
        $appointment->update(['status' => 'cancelled', 'slot_key' => null]);

        $waiting = WaitlistEntry::matching($appointment->doctor_id, $appointment->date->format('Y-m-d'))->count();

        return back()->with('success', 'تم إلغاء الموعد.'.($waiting ? " يوجد $waiting في قائمة الانتظار يمكن منحهم هذا الوقت." : ''));
    }

    private function ensureStatus(Appointment $appointment, string ...$statuses): void
    {
        abort_unless(in_array($appointment->status, $statuses, true), 422, 'لا يمكن تنفيذ العملية على موعد بهذه الحالة.');
    }

    /** اختيار الطبيب والتاريخ (GET) ثم عرض المواعيد المتاحة */
    private function form(Request $request, Appointment $appointment)
    {
        $request->validate(['doctor_id' => ['nullable', 'integer'], 'date' => ['nullable', 'date_format:Y-m-d'], 'visit_type' => ['nullable', Rule::in(array_keys(Appointment::VISIT_TYPES))]]);

        $doctorId = (int) ($request->query('doctor_id') ?? old('doctor_id', $appointment->doctor_id));
        $date = $request->query('date') ?? old('date', $appointment->date?->format('Y-m-d') ?? today()->format('Y-m-d'));

        $visitType = $request->query('visit_type') ?? old('visit_type', $appointment->visit_type ?? 'short');
        $slots = $doctorId ? Slots::available($doctorId, $date, $appointment->id, $visitType === 'long') : [];

        if ($this->isCurrentSlot($appointment, $doctorId, $date) && $visitType === ($appointment->visit_type ?? 'short')) {
            $slots[$appointment->hhmm()] = ['clinic_id' => $appointment->clinic_id, 'clinic' => $appointment->clinic->name];
            ksort($slots);
        }

        return view('appointments.form', [
            'appointment' => $appointment,
            'doctors' => User::doctors()->with('specialties', 'schedules.clinic')->get(),
            'patients' => Patient::orderBy('name')->get(['id', 'name', 'phone']),
            'doctorId' => $doctorId,
            'date' => $date,
            'slots' => $slots,
            'visitType' => $visitType,
        ]);
    }

    private function isCurrentSlot(Appointment $appointment, int $doctorId, string $date): bool
    {
        return $appointment->exists
            && $appointment->doctor_id === $doctorId
            && $appointment->date->format('Y-m-d') === $date;
    }

    private function save(Request $request, Appointment $appointment): void
    {
        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'visit_type' => ['nullable', Rule::in(array_keys(Appointment::VISIT_TYPES))],
        ]);
        $data['visit_type'] ??= $appointment->visit_type ?? 'short';
        $long = $data['visit_type'] === 'long';

        $doctorId = (int) $data['doctor_id'];
        $unchanged = $this->isCurrentSlot($appointment, $doctorId, $data['date']) && $appointment->hhmm() === $data['time']
            && ($appointment->visit_type ?? 'short') === $data['visit_type'];

        if (! $unchanged || (int) $data['patient_id'] !== $appointment->patient_id) {
            $conflict = Appointment::conflictFor((int) $data['patient_id'], $doctorId, $data['date'], $data['time'], $appointment->id);
            if ($conflict) {
                throw ValidationException::withMessages(['patient_id' => $conflict]);
            }
        }

        if (! $unchanged) {
            $slot = Slots::available($doctorId, $data['date'], $appointment->id, $long)[$data['time']] ?? null;
            if (! $slot) {
                throw ValidationException::withMessages(['time' => 'هذا الموعد غير متاح.']);
            }
            // موعد جديد أو منقول: يُلغى التذكير والتأكيد السابقان
            $data += [
                'clinic_id' => $slot['clinic_id'], 'duration_minutes' => $long ? $slot['minutes'] : null,
                'slot_key' => Slots::key($doctorId, $data['date'], $data['time']),
                'is_overbook' => false, 'reminded_at' => null, 'confirmed_at' => null,
                // المدة حتى الموعد تحسب من لحظة الاتفاق على الوقت الجديد
                'rescheduled_at' => $appointment->exists ? now() : null,
            ];
        }
        $data['time'] .= ':00';

        try {
            $appointment->fill($data)->save();
            WaitlistEntry::fulfil($appointment);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['time' => 'تم حجز هذا الموعد للتو.']);
        }
    }
}
