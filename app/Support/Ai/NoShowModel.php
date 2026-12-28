<?php

namespace App\Support\Ai;

/**
 * انحدار لوجستي للتنبؤ بعدم الحضور، مكتوب بالكامل بـ PHP ليبقى قابلاً للتفسير.
 * لا يستخدم أي خصائص حساسة (جنس، عمر، تشخيص، أمراض، تأمين، عنوان).
 */
class NoShowModel
{
    /** الخاصية => الوصف */
    public const FEATURES = [
        'lead_days' => 'المدة بين الحجز والموعد',
        'no_show_rate' => 'نسبة الغياب السابقة',
        'cancel_rate' => 'نسبة الإلغاء السابقة',
        'experience' => 'عدد الزيارات السابقة المكتملة',
        'first_visit' => 'أول موعد للمريض',
        'online' => 'الحجز عن بعد',
        'early' => 'موعد صباحي مبكر (قبل 10)',
        'late' => 'موعد متأخر (بعد 15)',
        'end_of_week' => 'آخر أيام الأسبوع (الخميس/الجمعة)',
        'unusual_time' => 'وقت يخالف عادة المريض',
        'long_visit' => 'زيارة طويلة',
        'reminded' => 'أُرسل تذكير',
        'confirmed' => 'أكد المريض حضوره',
    ];

    /** معاملات مفترضة تولَّد منها بيانات التدريب الأولية */
    private const PRIOR = [
        'bias' => -1.9, 'lead_days' => 1.3, 'no_show_rate' => 3.2, 'cancel_rate' => 1.0, 'experience' => -0.7,
        'first_visit' => 0.45, 'online' => 0.35, 'early' => 0.25, 'late' => 0.3, 'end_of_week' => 0.3,
        'unusual_time' => 0.6, 'long_visit' => -0.2, 'reminded' => -0.35, 'confirmed' => -1.1,
    ];

    private static ?array $model = null;

    /** تحويل سياق الموعد إلى متجه أرقام */
    public static function vector(array $c): array
    {
        $past = $c['shows'] + $c['no_shows'];

        return [
            'lead_days' => min($c['lead_days'], 60) / 30,
            // تنعيم: مريض بلا تاريخ لا يُعد غائباً ولا ملتزماً
            'no_show_rate' => ($c['no_shows'] + 0.3) / ($past + 2),
            'cancel_rate' => $c['cancels'] / ($past + $c['cancels'] + 2),
            'experience' => min($c['shows'], 10) / 10,
            'first_visit' => $past + $c['cancels'] === 0 ? 1 : 0,
            'online' => (int) $c['online'],
            'early' => $c['hour'] < 10 ? 1 : 0,
            'late' => $c['hour'] >= 15 ? 1 : 0,
            'end_of_week' => in_array($c['weekday'], [4, 5], true) ? 1 : 0,
            'unusual_time' => (int) $c['unusual_time'],
            'long_visit' => (int) $c['long_visit'],
            'reminded' => (int) $c['reminded'],
            'confirmed' => (int) $c['confirmed'],
        ];
    }

    public static function path(): string
    {
        return storage_path('app/private/noshow_model.json');
    }

    /** النموذج المحفوظ، أو تدريب أولي على البيانات الاصطناعية */
    public static function load(): array
    {
        if (self::$model === null) {
            self::$model = is_file(self::path())
                ? json_decode(file_get_contents(self::path()), true)
                : self::train();
        }

        return self::$model;
    }

    /**
     * @param  array  $real  [[context, 0|1], ...] من سجلات المركز (1 = لم يحضر)
     */
    public static function train(array $real = []): array
    {
        mt_srand(2026);
        $synthetic = [];
        for ($i = 0; $i < 2500; $i++) {
            $x = self::vector(Synthetic::context());
            $synthetic[] = [$x, self::rand() < self::sigmoid(self::score(self::PRIOR, $x)) ? 1 : 0, 1.0];
        }

        // خُمس البيانات للاختبار، وسجلات المركز بوزن أعلى في التدريب
        $real = array_map(fn ($r) => [self::vector($r[0]), $r[1], 3.0], $real);
        shuffle($real);
        $testSynthetic = array_splice($synthetic, 0, 500);
        $testReal = count($real) >= 50 ? array_splice($real, 0, intdiv(count($real), 5)) : [];
        $train = array_merge($synthetic, $real);

        $names = array_keys(self::FEATURES);
        $means = [];
        foreach ($names as $n) {
            $means[$n] = array_sum(array_map(fn ($r) => $r[0][$n], $train)) / count($train);
        }

        $w = array_fill_keys(['bias', ...$names], 0.0);
        $total = array_sum(array_column($train, 2));
        for ($epoch = 0; $epoch < 350; $epoch++) {
            $g = array_fill_keys(['bias', ...$names], 0.0);
            foreach ($train as [$x, $y, $weight]) {
                $error = (self::sigmoid(self::score($w, $x)) - $y) * $weight;
                $g['bias'] += $error;
                foreach ($names as $n) {
                    $g[$n] += $error * $x[$n];
                }
            }
            foreach ($g as $n => $value) {
                $w[$n] -= 1.5 * ($value / $total + ($n === 'bias' ? 0 : 0.0005 * $w[$n]));
            }
        }
        mt_srand();

        $model = [
            'weights' => $w,
            'means' => $means,
            'trained_at' => date('Y-m-d H:i'),
            'synthetic' => count($synthetic),
            'real' => count($real) + count($testReal),
            'metrics' => self::evaluate($w, $testReal ?: $testSynthetic),
            'metrics_on' => $testReal ? 'سجلات المركز' : 'بيانات اصطناعية',
        ];

        if (! is_dir(dirname(self::path()))) {
            mkdir(dirname(self::path()), 0775, true);
        }
        file_put_contents(self::path(), json_encode($model, JSON_PRETTY_PRINT));

        return self::$model = $model;
    }

    public static function predict(array $context): float
    {
        return self::sigmoid(self::score(self::load()['weights'], self::vector($context)));
    }

    /**
     * أثر كل خاصية مقارنة بالموعد المتوسط (بوحدة log-odds).
     * القيمة الموجبة ترفع الخطورة والسالبة تخفضها.
     */
    public static function contributions(array $context): array
    {
        $model = self::load();
        $out = [];
        foreach (self::vector($context) as $name => $value) {
            $out[$name] = $model['weights'][$name] * ($value - $model['means'][$name]);
        }
        uasort($out, fn ($a, $b) => abs($b) <=> abs($a));

        return $out;
    }

    public static function sigmoid(float $z): float
    {
        return 1 / (1 + exp(-$z));
    }

    private static function score(array $w, array $x): float
    {
        $z = $w['bias'];
        foreach ($x as $n => $v) {
            $z += $w[$n] * $v;
        }

        return $z;
    }

    private static function rand(): float
    {
        return mt_rand() / mt_getrandmax();
    }

    private static function evaluate(array $w, array $rows): array
    {
        $scored = array_map(fn ($r) => [self::sigmoid(self::score($w, $r[0])), $r[1]], $rows);
        usort($scored, fn ($a, $b) => $a[0] <=> $b[0]);

        $positives = 0;
        $rankSum = 0;
        $brier = 0;
        $correct = 0;
        $bins = [];
        foreach ($scored as $i => [$p, $y]) {
            if ($y) {
                $positives++;
                $rankSum += $i + 1;
            }
            $brier += ($p - $y) ** 2;
            $correct += ($p >= 0.5) === (bool) $y ? 1 : 0;
            $bin = min((int) ($p * 5), 4);
            $bins[$bin]['p'] = ($bins[$bin]['p'] ?? 0) + $p;
            $bins[$bin]['y'] = ($bins[$bin]['y'] ?? 0) + $y;
            $bins[$bin]['n'] = ($bins[$bin]['n'] ?? 0) + 1;
        }
        $n = count($scored);
        $negatives = $n - $positives;
        ksort($bins);

        return [
            'n' => $n,
            'auc' => $positives && $negatives ? round(($rankSum - $positives * ($positives + 1) / 2) / ($positives * $negatives), 3) : null,
            'accuracy' => round($correct / $n, 3),
            'baseline_accuracy' => round(max($positives, $negatives) / $n, 3),
            'brier' => round($brier / $n, 3),
            'calibration' => array_map(fn ($b) => ['predicted' => round($b['p'] / $b['n'], 3), 'actual' => round($b['y'] / $b['n'], 3), 'n' => $b['n']], $bins),
        ];
    }
}
