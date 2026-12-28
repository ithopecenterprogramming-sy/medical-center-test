<?php

namespace App\Support\Ai;

/** سياقات مواعيد عشوائية واقعية الشكل (للتدريب الأولي والمحاكاة) */
class Synthetic
{
    public static function context(): array
    {
        $r = fn () => mt_rand() / mt_getrandmax();
        $history = $r() < 0.3 ? 0 : mt_rand(1, 10);
        $tendency = $r() ** 2.5; // أغلب المرضى ملتزمون
        $noShows = 0;
        for ($i = 0; $i < $history; $i++) {
            $noShows += $r() < $tendency ? 1 : 0;
        }

        return [
            'lead_days' => (int) (($r() ** 2) * 45),
            'shows' => $history - $noShows,
            'no_shows' => $noShows,
            'cancels' => $history && $r() < 0.25 ? mt_rand(1, 3) : 0,
            'online' => $r() < 0.35,
            'hour' => mt_rand(9, 16),
            'weekday' => [6, 0, 1, 2, 3, 4][mt_rand(0, 5)],
            'unusual_time' => $history > 1 && $r() < 0.25,
            'long_visit' => $r() < 0.2,
            'reminded' => $r() < 0.3,
            'confirmed' => $r() < 0.25,
        ];
    }
}
