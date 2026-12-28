<?php

namespace App\Support\Ai;

use App\Models\Appointment;
use App\Models\WaitlistEntry;
use App\Support\Slots;
use Illuminate\Support\Collection;

/** يحول الاحتمال إلى قرارات جدولة مع سبب كل قرار */
class Advisor
{
    public const LEVELS = ['low' => 'منخفضة', 'medium' => 'متوسطة', 'high' => 'عالية'];

    public static function level(float $p): string
    {
        $t = config('ai.thresholds');

        return $p >= $t['call'] ? 'high' : ($p >= $t['reminder'] ? 'medium' : 'low');
    }

    /** @return array<int,array{p:float,level:string,context:array}> */
    public static function scores(Collection $appointments): array
    {
        $out = [];
        foreach (History::contexts($appointments) as $id => $context) {
            $p = NoShowModel::predict($context);
            $out[$id] = ['p' => $p, 'level' => self::level($p), 'context' => $context];
        }

        return $out;
    }

    /** أسباب التنبؤ: أقوى العوامل الرافعة والخافضة */
    public static function explain(array $context): array
    {
        $up = $down = [];
        foreach (NoShowModel::contributions($context) as $feature => $value) {
            if (abs($value) < 0.08) {
                continue;
            }
            $row = ['label' => NoShowModel::FEATURES[$feature], 'text' => History::describe($feature, $context), 'value' => $value];
            $value > 0 ? $up[] = $row : $down[] = $row;
        }

        return ['up' => array_slice($up, 0, 5), 'down' => array_slice($down, 0, 5)];
    }

    /** القرارات المقترحة وسبب كل منها */
    public static function decide(Appointment $a, float $p, array $context): array
    {
        $t = config('ai.thresholds');
        $pct = fn (float $v) => round($v * 100).'%';
        $why = fn (string $key) => "احتمال الغياب {$pct($p)} يبلغ حد هذا الإجراء ({$pct($t[$key])})";
        $out = [];

        if ($p < $t['reminder']) {
            $out['keep'] = ['تثبيت الموعد بصورة طبيعية', "احتمال الغياب {$pct($p)} أقل من حد التذكير ({$pct($t['reminder'])})"];
        }
        if ($p >= $t['reminder']) {
            $out['remind'] = ['إرسال تذكير إضافي', $why('reminder').($context['reminded'] ? '، وقد أُرسل تذكير سابقاً' : '، ولم يُرسل تذكير بعد')];
        }
        if ($p >= $t['confirm'] && ! $context['confirmed']) {
            $out['confirm'] = ['طلب تأكيد الحضور', $why('confirm').'، ولم يؤكد المريض بعد'];
        }
        if ($p >= $t['call']) {
            $out['call'] = ['ترشيح المريض للاتصال الهاتفي', $why('call').'، والرسائل وحدها قد لا تكفي'];
        }
        if ($p >= $t['waitlist']) {
            $waiting = WaitlistEntry::matching($a->doctor_id, $a->date->format('Y-m-d'))->count();
            $out['waitlist'] = ['تفعيل قائمة الانتظار', $why('waitlist').($waiting ? "، ويوجد $waiting في قائمة الانتظار لهذا الطبيب والتاريخ" : '، ولا يوجد حالياً أحد في قائمة الانتظار')];
        }
        if ($p >= $t['overbook']) {
            $check = Overbooking::check($a, $p);
            if ($check['allowed']) {
                $out['overbook'] = ['السماح بالحجز المزدوج', $why('overbook').'، وشروط الأمان محققة'];
            } else {
                $out['no_overbook'] = ['الحجز المزدوج غير مسموح', implode('، ', $check['blocked'])];
            }
        }

        return $out;
    }

    /** أوقات أقل خطورة لنفس المريض والطبيب */
    public static function alternatives(Appointment $a, float $current, int $limit = 3): array
    {
        $cfg = config('ai.alternative');
        $patient = Appointment::where('patient_id', $a->patient_id)->get(['id', 'patient_id', 'date', 'time', 'status']);
        $found = [];

        for ($d = 0; $d <= $cfg['days']; $d++) {
            $date = today()->addDays($d)->format('Y-m-d');
            foreach (Slots::available($a->doctor_id, $date, $a->id, $a->visit_type === 'long') as $time => $slot) {
                $candidate = (clone $a)->forceFill(['date' => $date, 'time' => "$time:00", 'rescheduled_at' => now(), 'reminded_at' => null, 'confirmed_at' => null]);
                $context = History::context($candidate, $patient);
                $p = NoShowModel::predict($context);
                if ($current - $p >= $cfg['min_gain']) {
                    // أفضل وقت واحد لكل يوم
                    if (! isset($found[$date]) || $p < $found[$date]['p']) {
                        $found[$date] = ['date' => $date, 'time' => $time, 'p' => $p, 'why' => self::difference($a, $context)];
                    }
                }
            }
        }
        usort($found, fn ($x, $y) => $x['p'] <=> $y['p']);

        return array_slice($found, 0, $limit);
    }

    private static function difference(Appointment $a, array $new): string
    {
        $old = NoShowModel::contributions(History::context($a));
        $reasons = [];
        foreach (NoShowModel::contributions($new) as $feature => $value) {
            if (($old[$feature] ?? 0) - $value > 0.1 && ! in_array($feature, ['reminded', 'confirmed'], true)) {
                $reasons[] = History::describe($feature, $new);
            }
        }

        return implode('، ', array_slice($reasons, 0, 3));
    }
}
