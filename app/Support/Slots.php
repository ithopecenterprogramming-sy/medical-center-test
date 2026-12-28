<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\DoctorLeave;
use App\Models\DoctorSchedule;
use Carbon\Carbon;

class Slots
{
    /** أقصى مدة للحجز المسبق بالأيام */
    public const MAX_DAYS = 60;

    /**
     * المواعيد المتاحة لطبيب في تاريخ معين حسب جدول دوامه.
     * المفتاح "HH:MM" والقيمة ['clinic_id' => .., 'clinic' => ..]
     */
    public static function available(int $doctorId, string $date, ?int $ignoreAppointmentId = null, bool $long = false): array
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }
        $day = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        if ($day->lt(today()) || $day->gt(today()->addDays(self::MAX_DAYS))) {
            return [];
        }

        $onLeave = DoctorLeave::where('doctor_id', $doctorId)
            ->whereDate('from_date', '<=', $date)
            ->whereDate('to_date', '>=', $date)
            ->exists();
        if ($onLeave) {
            return [];
        }

        $taken = Appointment::where('doctor_id', $doctorId)
            ->whereDate('date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->when($ignoreAppointmentId, fn ($q) => $q->where('id', '!=', $ignoreAppointmentId))
            ->get()
            ->map(function ($a) {
                $start = self::minutes($a->hhmm());

                return [$start, $start + max(1, (int) $a->duration_minutes)];
            });

        $schedules = DoctorSchedule::with('clinic')
            ->where('doctor_id', $doctorId)
            ->where('day_of_week', $day->dayOfWeek)
            ->orderBy('start_time')
            ->get();

        $slots = [];
        foreach ($schedules as $schedule) {
            $time = $day->copy()->setTimeFromTimeString($schedule->start_time);
            $end = $day->copy()->setTimeFromTimeString($schedule->end_time);

            $needed = $schedule->slot_minutes * ($long ? 2 : 1);

            while ($time->copy()->addMinutes($needed)->lte($end)) {
                $key = $time->format('H:i');
                $from = self::minutes($key);
                // مشغول إذا تقاطعت الفترة مع موعد قائم
                $busy = $taken->contains(fn ($t) => $t[0] < $from + $needed && $t[1] > $from);
                if ($time->isFuture() && ! $busy) {
                    $slots[$key] = ['clinic_id' => $schedule->clinic_id, 'clinic' => $schedule->clinic->name, 'minutes' => $needed];
                }
                $time->addMinutes($schedule->slot_minutes);
            }
        }

        return $slots;
    }

    private static function minutes(string $hhmm): int
    {
        return (int) substr($hhmm, 0, 2) * 60 + (int) substr($hhmm, 3, 2);
    }

    public static function key(int $doctorId, string $date, string $time): string
    {
        return "$doctorId|$date|$time";
    }
}
