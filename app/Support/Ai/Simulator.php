<?php

namespace App\Support\Ai;

/**
 * محاكاة يوم طبيب (8 ساعات) ومقارنة ثلاث سياسات على نفس المرضى ونفس العشوائية.
 * احتمالات الغياب من النموذج بعد معايرتها على معدل الغياب المطلوب.
 */
class Simulator
{
    public const DAY = 480;

    /** نسبة إشغال اليوم: تعطي 24 و28 و32 موعداً قصيراً */
    public const PRESSURES = ['low' => ['ضغط منخفض', 0.75], 'medium' => ['ضغط متوسط', 0.875], 'high' => ['ضغط عالٍ', 1.0]];

    public const RATES = [0.10, 0.20, 0.30];

    /** طول الموعد ومتوسط المعاينة الفعلية بالدقائق */
    public const VISITS = ['short' => ['معاينة عامة قصيرة', 15, 14], 'long' => ['زيارة تحتاج وقتاً طويلاً', 30, 28]];

    public const POLICIES = [
        'normal' => 'الجدولة العادية',
        'double' => 'حجز مزدوج آمن فقط',
        'adaptive' => 'الجدولة التكيفية الكاملة',
    ];

    public const DEFAULTS = ['days' => 300, 'remind' => 20, 'confirm' => 30, 'call' => 40, 'detect' => 30];

    public static function run(array $options): array
    {
        $o = $options + self::DEFAULTS;
        $results = [];
        foreach (self::VISITS as $visit => [, $length, $service]) {
            foreach (self::RATES as $rate) {
                mt_srand(7);
                $population = self::population($rate, $visit === 'long');
                foreach (self::PRESSURES as $pressure => [, $fill]) {
                    mt_srand(1000 + (int) ($rate * 100) + (int) ($fill * 1000) + $length);
                    $results[$visit][(int) round($rate * 100)][$pressure] = self::scenario($population, $visit, $length, $service, $fill, $o);
                }
            }
        }
        mt_srand();

        return $results;
    }

    /** مرضى بخصائص عشوائية: [logit المتنبأ, logit الحقيقي] مع معايرة المتوسط */
    private static function population(float $rate, bool $long): array
    {
        $weights = NoShowModel::load()['weights'];
        $people = [];
        for ($i = 0; $i < 1500; $i++) {
            $x = NoShowModel::vector(['reminded' => false, 'confirmed' => false, 'long_visit' => $long] + Synthetic::context());
            $z = $weights['bias'];
            foreach ($x as $name => $value) {
                $z += $weights[$name] * $value;
            }
            // الحقيقة لا تطابق النموذج تماماً
            $people[] = [$z, $z + 0.5 * self::normal()];
        }

        $low = -10.0;
        $high = 10.0;
        for ($step = 0; $step < 40; $step++) {
            $shift = ($low + $high) / 2;
            $mean = 0;
            foreach ($people as [, $true]) {
                $mean += NoShowModel::sigmoid($true + $shift);
            }
            $mean / count($people) > $rate ? $high = $shift : $low = $shift;
        }

        return array_map(fn ($p) => [$p[0] + $shift, $p[1] + $shift], $people);
    }

    private static function scenario(array $population, string $visit, int $length, int $service, float $fill, array $o): array
    {
        $capacity = intdiv(self::DAY, $length);
        $demand = (int) round($capacity * $fill);
        $totals = array_fill_keys(array_keys(self::POLICIES), []);

        for ($day = 0; $day < $o['days']; $day++) {
            $booked = [];
            $spare = [];
            for ($i = 0; $i < $demand; $i++) {
                $booked[intdiv($i * $capacity, $demand)] = self::patient($population, $service);
                $spare[] = self::patient($population, $service);
            }
            $extra = [];
            for ($i = 0; $i < $demand; $i++) {
                $extra[] = self::patient($population, $service);
            }
            foreach (array_keys(self::POLICIES) as $policy) {
                $metrics = self::day($policy, $booked, $spare, $extra, $length, $capacity, $visit, $o);
                foreach ($metrics as $key => $value) {
                    $totals[$policy][$key] = ($totals[$policy][$key] ?? 0) + $value;
                }
            }
        }

        return ['booked' => $demand] + array_map(fn ($m) => array_map(fn ($v) => $v / $o['days'], $m), $totals);
    }

    private static function patient(array $population, int $service): array
    {
        [$predicted, $true] = $population[mt_rand(0, count($population) - 1)];
        $sigma2 = log(1 + 0.3 ** 2);

        return [
            'z' => $predicted,
            'true' => $true,
            'show' => self::uniform(),
            'detect' => self::uniform(),
            'early' => -3 + 5 * self::normal(),
            'service' => exp(log($service) - $sigma2 / 2 + sqrt($sigma2) * self::normal()),
        ];
    }

    private static function day(string $policy, array $booked, array $spare, array $extra, int $length, int $capacity, string $visit, array $o): array
    {
        $t = config('ai.thresholds');
        $list = [];
        $risk = [];
        $replaced = 0;

        foreach ($booked as $slot => $patient) {
            $z = $patient['z'];
            $true = $patient['true'];
            if ($policy === 'adaptive') {
                $p = NoShowModel::sigmoid($z);
                foreach (['remind' => 'reminder', 'confirm' => 'confirm', 'call' => 'call'] as $action => $threshold) {
                    if ($p >= $t[$threshold]) {
                        $effect = log(max(0.05, 1 - $o[$action] / 100));
                        $z += $effect;
                        $true += $effect;
                    }
                }
                // اكتشاف الغياب مسبقاً عند التأكيد ثم ملء الوقت من قائمة الانتظار
                $absent = $patient['show'] < NoShowModel::sigmoid($true);
                if ($absent && $p >= max($t['confirm'], $t['waitlist']) && $patient['detect'] < $o['detect'] / 100) {
                    $patient = $spare[$replaced++];
                    $z = $patient['z'];
                    $true = $patient['true'];
                }
            }
            $list[] = [$slot * $length, $patient, $true];
            $risk[$slot] = NoShowModel::sigmoid($z);
        }

        $doubles = [];
        if ($policy !== 'normal' && $visit === 'short' && count($booked) === $capacity) {
            arsort($risk);
            $next = 0;
            foreach ($risk as $slot => $p1) {
                if (count($doubles) >= config('ai.overbook.max_per_day') || $p1 < $t['overbook']) {
                    break;
                }
                if (isset($doubles[$slot - 1]) || isset($doubles[$slot + 1])) {
                    continue;
                }
                $second = $extra[$next];
                if ((1 - $p1) * (1 - NoShowModel::sigmoid($second['z'])) > config('ai.overbook.max_both_attend')) {
                    continue;
                }
                $next++;
                $doubles[$slot] = true;
                $list[] = [$slot * $length, $second, $second['true']];
            }
        }

        $arrivals = [];
        foreach ($list as [$time, $patient, $true]) {
            if ($patient['show'] >= NoShowModel::sigmoid($true)) {
                $arrivals[] = [$time, $time + $patient['early'], $patient['service']];
            }
        }

        return self::serve($arrivals) + ['doubles' => count($doubles), 'replaced' => $replaced];
    }

    /** طبيب واحد: يأخذ صاحب أقدم موعد من الحاضرين */
    private static function serve(array $waiting): array
    {
        $count = count($waiting);
        $clock = 0.0;
        $busy = $wait = $maxWait = 0.0;

        while ($waiting) {
            $pick = null;
            $first = null;
            foreach ($waiting as $i => [$time, $arrival]) {
                if ($arrival <= $clock && ($pick === null || $time < $waiting[$pick][0])) {
                    $pick = $i;
                }
                if ($first === null || $arrival < $waiting[$first][1]) {
                    $first = $i;
                }
            }
            if ($pick === null) {
                $pick = $first;
                $clock = $waiting[$pick][1];
            }
            [$time, $arrival, $length] = $waiting[$pick];
            unset($waiting[$pick]);

            $start = max($clock, 0);
            $delay = max(0, $start - max($arrival, $time));
            $wait += $delay;
            $maxWait = max($maxWait, $delay);
            $clock = $start + $length;
            $busy += max(0, min($clock, self::DAY) - $start);
        }

        return [
            'attended' => $count,
            'utilization' => $busy / self::DAY * 100,
            'idle' => self::DAY - $busy,
            'wait' => $count ? $wait / $count : 0,
            'max_wait' => $maxWait,
            'overtime' => max(0, $clock - self::DAY),
        ];
    }

    private static function uniform(): float
    {
        return (mt_rand() + 1) / (mt_getrandmax() + 2);
    }

    private static function normal(): float
    {
        return sqrt(-2 * log(self::uniform())) * cos(2 * M_PI * self::uniform());
    }
}
