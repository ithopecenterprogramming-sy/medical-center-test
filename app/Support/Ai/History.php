<?php

namespace App\Support\Ai;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** بناء سياق كل موعد من سجل المريض السابق له فقط */
class History
{
    /** @return array<int,array> سياق لكل موعد بحسب رقمه */
    public static function contexts(Collection $appointments): array
    {
        $all = Appointment::whereIn('patient_id', $appointments->pluck('patient_id')->unique())
            ->get(['id', 'patient_id', 'date', 'time', 'status'])
            ->groupBy('patient_id');

        $out = [];
        foreach ($appointments as $a) {
            $out[$a->id] = self::context($a, $all->get($a->patient_id, collect()));
        }

        return $out;
    }

    public static function context(Appointment $a, ?Collection $patientAppointments = null): array
    {
        $patientAppointments ??= Appointment::where('patient_id', $a->patient_id)->get(['id', 'patient_id', 'date', 'time', 'status']);

        $at = $a->date->format('Y-m-d').' '.$a->time;
        $past = $patientAppointments->filter(fn ($p) => $p->id !== $a->id && $p->date->format('Y-m-d').' '.$p->time < $at);
        $attended = $past->whereIn('status', ['waiting', 'with_doctor', 'completed']);
        $hour = (int) substr($a->time, 0, 2);
        $mornings = $attended->filter(fn ($p) => (int) substr($p->time, 0, 2) < 12)->count();
        $share = $attended->count() ? $mornings / $attended->count() : 0.5;
        $booked = $a->rescheduled_at ?? $a->created_at ?? Carbon::now();

        return [
            'lead_days' => max(0, (int) $booked->copy()->startOfDay()->diffInDays($a->date->copy()->startOfDay(), false)),
            'shows' => $attended->count(),
            'no_shows' => $past->where('status', 'no_show')->count(),
            'cancels' => $past->where('status', 'cancelled')->count(),
            'online' => $a->source === 'online',
            'hour' => $hour,
            'weekday' => $a->date->dayOfWeek,
            // عادة المريض: أغلب حضوره في الفترة الأخرى
            'unusual_time' => $attended->count() >= 2 && ($hour < 12 ? $share <= 0.25 : $share >= 0.75),
            'long_visit' => $a->visit_type === 'long',
            'reminded' => $a->reminded_at !== null,
            'confirmed' => $a->confirmed_at !== null,
        ];
    }

    /** سبب مقروء لأثر الخاصية */
    public static function describe(string $feature, array $c): string
    {
        return match ($feature) {
            'lead_days' => "حُجز قبل {$c['lead_days']} يوماً من الموعد",
            'no_show_rate' => $c['shows'] + $c['no_shows'] === 0 ? 'لا يوجد سجل حضور سابق' : "غاب {$c['no_shows']} من ".($c['shows'] + $c['no_shows']).' مواعيد سابقة',
            'cancel_rate' => "ألغى {$c['cancels']} من مواعيده السابقة",
            'experience' => $c['shows'] ? "حضر {$c['shows']} زيارات سابقة" : 'لم يحضر أي زيارة سابقة',
            'first_visit' => $c['shows'] + $c['no_shows'] + $c['cancels'] === 0 ? 'هذا أول موعد له' : 'له مواعيد سابقة',
            'online' => $c['online'] ? 'الحجز تم عن بعد' : 'الحجز تم من الاستقبال',
            'early' => $c['hour'] < 10 ? 'الموعد صباحي مبكر' : 'الموعد ليس في الصباح المبكر',
            'late' => $c['hour'] >= 15 ? 'الموعد في آخر الدوام' : 'الموعد ليس في آخر الدوام',
            'end_of_week' => in_array($c['weekday'], [4, 5], true) ? 'الموعد آخر الأسبوع' : 'الموعد ليس آخر الأسبوع',
            'unusual_time' => $c['unusual_time'] ? 'الوقت يخالف الفترة التي يحضر فيها عادة' : 'الوقت لا يخالف عادته',
            'long_visit' => $c['long_visit'] ? 'الزيارة طويلة' : 'الزيارة قصيرة',
            'reminded' => $c['reminded'] ? 'أُرسل له تذكير' : 'لم يُرسل له تذكير',
            'confirmed' => $c['confirmed'] ? 'أكد حضوره' : 'لم يؤكد حضوره بعد',
            default => $feature,
        };
    }
}
