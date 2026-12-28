<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Support\Notify;
use App\Support\Slots;
use App\Support\Text;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** الحجز عن بعد (بدون تسجيل دخول). يصل الطلب إلى الاستقبال لتأكيده. */
class BookingController extends Controller
{
    public function create(Request $request)
    {
        $request->validate(['doctor_id' => ['nullable', 'integer'], 'date' => ['nullable', 'date_format:Y-m-d']]);

        $doctorId = (int) ($request->query('doctor_id') ?? old('doctor_id'));
        $date = $request->query('date') ?? old('date', today()->format('Y-m-d'));
        $doctors = User::doctors()->with('specialties', 'schedules.clinic')->get();
        $slots = $doctors->contains('id', $doctorId) ? Slots::available($doctorId, $date) : [];

        return view('booking.create', compact('doctors', 'doctorId', 'date', 'slots'));
    }

    /** متابعة الطلب برمز المتابعة ورقم الهاتف */
    public function track(Request $request)
    {
        $appointment = $request->isMethod('post') ? $this->findByCode($request) : null;

        return view('booking.track', compact('appointment'));
    }

    public function cancel(Request $request)
    {
        $appointment = $this->findByCode($request);
        abort_unless($appointment->cancellableByPatient(), 422, 'لا يمكن إلغاء هذا الموعد.');
        $appointment->update(['status' => 'cancelled', 'slot_key' => null]);
        Notify::role('receptionist', 'ألغى مريض موعده عن بعد', route('appointments.index', ['status' => 'cancelled'], false));

        return redirect()->route('booking.track')->with('success', 'تم إلغاء الموعد.');
    }

    /** تأكيد الحضور من قبل المريض */
    public function confirmAttendance(Request $request)
    {
        $appointment = $this->findByCode($request);
        abort_unless($appointment->cancellableByPatient(), 422, 'لا يمكن تأكيد هذا الموعد.');
        $appointment->update(['confirmed_at' => now()]);

        return redirect()->route('booking.track')->with('success', 'شكراً، تم تأكيد حضورك.');
    }

    private function findByCode(Request $request): Appointment
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:12'], 'phone' => ['required', 'string', 'max:20']]);

        $appointment = Appointment::with('doctor', 'clinic')
            ->where('tracking_code', strtoupper($data['code']))
            ->whereRelation('patient', 'phone', $data['phone'])
            ->first();

        if (! $appointment) {
            throw ValidationException::withMessages(['code' => 'لم يتم العثور على موعد بهذه البيانات.']);
        }

        return $appointment;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'doctor_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $doctorId = (int) $data['doctor_id'];
        $slot = Slots::available($doctorId, $data['date'])[$data['time']] ?? null;
        if (! $slot) {
            throw ValidationException::withMessages(['time' => 'هذا الموعد غير متاح، اختر موعداً آخر.']);
        }

        // حد أقصى للطلبات المعلقة لكل رقم هاتف
        $pending = Appointment::where('status', 'pending')
            ->whereDate('date', '>=', today())
            ->whereRelation('patient', 'phone', $data['phone'])
            ->count();
        if ($pending >= 3) {
            throw ValidationException::withMessages(['phone' => 'لديك طلبات حجز بانتظار التأكيد، يرجى التواصل مع الاستقبال.']);
        }

        try {
            $appointment = DB::transaction(function () use ($data, $doctorId, $slot) {
                $patient = Patient::where('name_key', Text::key($data['name']))->where('phone', $data['phone'])->first()
                    ?? Patient::create(['name' => $data['name'], 'phone' => $data['phone']]);
                if ($conflict = Appointment::conflictFor($patient->id, $doctorId, $data['date'], $data['time'])) {
                    throw ValidationException::withMessages(['time' => $conflict]);
                }

                return $patient->appointments()->create([
                    'doctor_id' => $doctorId,
                    'clinic_id' => $slot['clinic_id'],
                    'date' => $data['date'],
                    'time' => $data['time'].':00',
                    'slot_key' => Slots::key($doctorId, $data['date'], $data['time']),
                    'status' => 'pending',
                    'source' => 'online',
                    'tracking_code' => strtoupper(Str::random(8)),
                    'notes' => $data['notes'] ?? null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['time' => 'تم حجز هذا الموعد للتو، اختر موعداً آخر.']);
        }

        Notify::role('receptionist', 'طلب حجز جديد عن بعد', route('appointments.index', ['status' => 'pending'], false));

        return redirect()->route('booking.create')->with('success',
            "تم إرسال طلب الحجز بتاريخ {$data['date']} الساعة {$data['time']}. رمز المتابعة: {$appointment->tracking_code} (احتفظ به). سيقوم الاستقبال بتأكيده.");
    }
}
