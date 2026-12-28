@extends('layouts.app')
@section('title', 'المحاكاة')
@section('content')
@php use App\Support\Ai\Simulator as S; @endphp
<div class="bar"><h1>محاكاة الجدولة - طبيب 8 ساعات يومياً</h1>@if ($results)<button class="btn sm gray no-print" onclick="print()">طباعة</button>@endif</div>
<form class="card inline-form no-print">
    <label style="margin:0">عدد الأيام لكل حالة</label><input type="number" name="days" min="20" max="1000" value="{{ $options['days'] }}" style="width:100px">
    <label style="margin:0">أثر التذكير %</label><input type="number" name="remind" min="0" max="90" value="{{ $options['remind'] }}" style="width:80px">
    <label style="margin:0">أثر التأكيد %</label><input type="number" name="confirm" min="0" max="90" value="{{ $options['confirm'] }}" style="width:80px">
    <label style="margin:0">أثر الاتصال %</label><input type="number" name="call" min="0" max="90" value="{{ $options['call'] }}" style="width:80px">
    <label style="margin:0">كشف الغياب مسبقاً %</label><input type="number" name="detect" min="0" max="100" value="{{ $options['detect'] }}" style="width:80px">
    <button class="btn">تشغيل المحاكاة</button>
</form>
<div class="card">
    <p>المواعيد القصيرة 15 دقيقة (32 وقتاً، ويحجز منها 24 أو 28 أو 32)، والطويلة 30 دقيقة (16 وقتاً، ويحجز 12 أو 14 أو 16). تقارن السياسات الثلاث على المرضى أنفسهم.</p>
    <p class="muted">آثار التذكير والتأكيد والاتصال <b>افتراضات</b> وليست مقاسة (نسبة خفض أرجحية الغياب)، وكذلك توفر مرضى في قائمة الانتظار. نتائج "التكيفية الكاملة" تتبعها مباشرة.</p>
</div>
@if ($results)
    @foreach (S::VISITS as $visit => [$visitLabel, $length])
        <div class="card">
            <h2>{{ $visitLabel }}</h2>
            <div class="table-wrap">
                <table class="sim">
                    <thead><tr><th>السياسة</th><th>الحاضرون</th><th>إشغال الطبيب</th><th>الفراغ (د)</th><th>متوسط الانتظار (د)</th><th>أطول انتظار (د)</th><th>العمل الإضافي (د)</th><th>حجز مزدوج</th><th>ملء من الانتظار</th></tr></thead>
                    <tbody>
                    @foreach ($results[$visit] as $rate => $pressures)
                        @foreach ($pressures as $pressure => $r)
                            <tr class="group"><td colspan="9">معدل غياب {{ $rate }}% - {{ S::PRESSURES[$pressure][0] }} ({{ $r['booked'] }} موعد)</td></tr>
                            @foreach (S::POLICIES as $policy => $label)
                                @php $m = $r[$policy]; @endphp
                                <tr><td>{{ $label }}</td><td>{{ number_format($m['attended'], 1) }}</td><td>{{ number_format($m['utilization']) }}%</td><td>{{ number_format($m['idle']) }}</td><td>{{ number_format($m['wait'], 1) }}</td><td>{{ number_format($m['max_wait']) }}</td><td>{{ number_format($m['overtime'], 1) }}</td><td>{{ number_format($m['doubles'], 1) }}</td><td>{{ number_format($m['replaced'], 1) }}</td></tr>
                            @endforeach
                        @endforeach
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
@endif
@endsection
