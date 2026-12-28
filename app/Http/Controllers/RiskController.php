<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Support\Ai\Advisor;
use App\Support\Ai\History;
use App\Support\Ai\NoShowModel;
use App\Support\Ai\Overbooking;
use App\Support\Slots;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** التنبؤ بعدم الحضور وقرارات الجدولة */
class RiskController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['date' => ['nullable', 'date_format:Y-m-d'], 'doctor_id' => ['nullable', 'integer']]);
        $date = $filters['date'] ?? today()->addDay()->format('Y-m-d');

        $appointments = Appointment::with('patient', 'doctor')
            ->whereDate('date', $date)->whereIn('status', ['pending', 'booked'])
            ->when($filters['doctor_id'] ?? null, fn ($q, $v) => $q->where('doctor_id', $v))
            ->get();
        $risks = Advisor::scores($appointments);
        $appointments = $appointments->sortByDesc(fn ($a) => $risks[$a->id]['p'])->values();
        foreach ($appointments as $a) {
            $risks[$a->id]['decisions'] = Advisor::decide($a, $risks[$a->id]['p'], $risks[$a->id]['context']);
        }
        $unrecorded = $this->past()->count();

        return view('risk.index', compact('appointments', 'risks', 'date', 'unrecorded') + ['doctors' => User::doctors()->get()]);
    }

    public function show(Appointment $appointment)
    {
        $appointment->load('patient', 'doctor', 'clinic');
        $context = History::context($appointment);
        $p = NoShowModel::predict($context);
        $upcoming = in_array($appointment->status, ['pending', 'booked'], true) && $appointment->date->gte(today());

        return view('risk.show', [
            'a' => $appointment,
            'p' => $p,
            'level' => Advisor::level($p),
            'explain' => Advisor::explain($context),
            'upcoming' => $upcoming,
            'decisions' => $upcoming ? Advisor::decide($appointment, $p, $context) : [],
            'alternatives' => $upcoming && $p >= config('ai.thresholds.reminder') ? Advisor::alternatives($appointment, $p) : [],
            'waiting' => WaitlistEntry::with('patient')->matching($appointment->doctor_id, $appointment->date->format('Y-m-d'))->get(),
            'patients' => Patient::where('id', '!=', $appointment->patient_id)->orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function remind(Appointment $appointment)
    {
        $this->ensureUpcoming($appointment);
        $appointment->update(['reminded_at' => now()]);

        return back()->with('success', 'تم تسجيل إرسال التذكير.');
    }

    public function confirmed(Appointment $appointment)
    {
        $this->ensureUpcoming($appointment);
        $appointment->update(['confirmed_at' => now()]);

        return back()->with('success', 'تم تسجيل تأكيد الحضور.');
    }

    public function call(Request $request, Appointment $appointment)
    {
        $this->ensureUpcoming($appointment);
        $data = $request->validate([
            'result' => ['required', 'in:confirmed,no_answer,cancel'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $label = ['confirmed' => 'أكد الحضور', 'no_answer' => 'لم يرد', 'cancel' => 'طلب الإلغاء'][$data['result']];

        $changes = ['called_at' => now(), 'call_note' => trim($label.' - '.($data['note'] ?? ''), ' -')];
        if ($data['result'] === 'confirmed') {
            $changes['confirmed_at'] = now();
        }
        if ($data['result'] === 'cancel') {
            if ($appointment->invoices()->where('status', '!=', 'cancelled')->exists()) {
                return back()->with('error', 'للموعد فاتورة، ألغِ الفاتورة أولاً.');
            }
            $changes += ['status' => 'cancelled', 'slot_key' => null];
        }
        $appointment->update($changes);

        return back()->with('success', 'تم تسجيل نتيجة الاتصال.');
    }

    public function noShow(Appointment $appointment)
    {
        abort_unless($appointment->status === 'booked' && $appointment->date->copy()->setTimeFromTimeString($appointment->time)->isPast(), 422, 'يسجل الغياب لموعد محجوز فات وقته.');
        $appointment->update(['status' => 'no_show', 'slot_key' => null]);

        return back()->with('success', 'تم تسجيل الغياب.');
    }

    /** تسجيل غياب كل المواعيد المحجوزة في أيام سابقة */
    public function markPast()
    {
        $items = $this->past()->get();
        $items->each->update(['status' => 'no_show', 'slot_key' => null]);

        return back()->with('success', "سُجل غياب {$items->count()} موعد.");
    }

    public function overbook(Request $request, Appointment $appointment)
    {
        $data = $request->validate(['patient_id' => ['required', 'integer', 'exists:patients,id']]);
        abort_if((int) $data['patient_id'] === $appointment->patient_id, 422, 'المريض نفسه محجوز في هذا الوقت.');

        DB::transaction(function () use ($appointment, $data) {
            $first = Appointment::lockForUpdate()->findOrFail($appointment->id);
            $p1 = NoShowModel::predict(History::context($first));
            $check = Overbooking::check($first, $p1);
            if (! $check['allowed']) {
                throw ValidationException::withMessages(['patient_id' => 'الحجز المزدوج غير مسموح: '.implode('، ', $check['blocked'])]);
            }

            if ($conflict = Appointment::conflictFor((int) $data['patient_id'], $first->doctor_id, $first->date->format('Y-m-d'), $first->time)) {
                throw ValidationException::withMessages(['patient_id' => $conflict]);
            }

            $second = new Appointment([
                'patient_id' => $data['patient_id'], 'doctor_id' => $first->doctor_id, 'clinic_id' => $first->clinic_id,
                'date' => $first->date, 'time' => $first->time, 'status' => 'booked', 'source' => 'reception',
                'visit_type' => 'short', 'is_overbook' => true,
                'slot_key' => Slots::key($first->doctor_id, $first->date->format('Y-m-d'), $first->hhmm()).'|2',
            ]);
            $both = (1 - $p1) * (1 - NoShowModel::predict(History::context($second)));
            if ($both > config('ai.overbook.max_both_attend')) {
                throw ValidationException::withMessages(['patient_id' => 'احتمال حضور المريضين معاً '.round($both * 100).'% أعلى من الحد الآمن.']);
            }
            $second->save();
            WaitlistEntry::fulfil($second);
        });

        return back()->with('success', 'تم الحجز المزدوج.');
    }

    private function past()
    {
        return Appointment::where('status', 'booked')->whereDate('date', '<', today());
    }

    private function ensureUpcoming(Appointment $appointment): void
    {
        abort_unless(in_array($appointment->status, ['pending', 'booked'], true) && $appointment->date->gte(today()), 422, 'الموعد ليس قادماً.');
    }
}
