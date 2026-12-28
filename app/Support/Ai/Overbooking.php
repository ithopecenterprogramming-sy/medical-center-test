<?php

namespace App\Support\Ai;

use App\Models\Appointment;
use App\Support\Slots;

/** شروط الأمان للحجز المزدوج */
class Overbooking
{
    /** @return array{allowed:bool,blocked:string[]} */
    public static function check(Appointment $a, float $p): array
    {
        $blocked = [];
        if (! in_array($a->status, ['pending', 'booked'], true) || $a->date->copy()->setTimeFromTimeString($a->time)->isPast()) {
            $blocked[] = 'الموعد ليس قادماً';
        }
        if ($p < config('ai.thresholds.overbook')) {
            $blocked[] = 'احتمال الغياب أقل من الحد';
        }
        if ($a->confirmed_at) {
            $blocked[] = 'المريض أكد حضوره';
        }
        if ($a->visit_type === 'long') {
            $blocked[] = 'الزيارة طويلة';
        }

        $day = Appointment::where('doctor_id', $a->doctor_id)->whereDate('date', $a->date)
            ->whereNotIn('status', ['cancelled', 'no_show'])->get();

        if ($day->where('time', $a->time)->count() > 1) {
            $blocked[] = 'الوقت محجوز مرتين بالفعل';
        }
        $doubles = $day->where('is_overbook', true);
        if ($doubles->count() >= config('ai.overbook.max_per_day')) {
            $blocked[] = 'بلغ الطبيب الحد اليومي للحجز المزدوج';
        }
        $minutes = fn (string $t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
        if ($doubles->contains(fn ($d) => $d->time !== $a->time && abs($minutes($d->time) - $minutes($a->time)) <= 20)) {
            $blocked[] = 'يوجد حجز مزدوج في وقت مجاور';
        }

        // لا داعي للازدواج ما دام في اليوم وقت شاغر
        if (Slots::available($a->doctor_id, $a->date->format('Y-m-d'))) {
            $blocked[] = 'توجد أوقات شاغرة في اليوم نفسه';
        }

        return ['allowed' => ! $blocked, 'blocked' => $blocked];
    }
}
