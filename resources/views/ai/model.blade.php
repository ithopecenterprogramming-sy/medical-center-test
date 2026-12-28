@extends('layouts.app')
@section('title', 'نموذج التنبؤ')
@section('content')
@php $m = $model['metrics']; $max = max(array_map('abs', array_diff_key($model['weights'], ['bias' => 0]))) ?: 1; @endphp
<div class="bar">
    <h1>نموذج التنبؤ بعدم الحضور</h1>
    @include('partials.post', ['action' => route('ai.retrain'), 'label' => 'إعادة التدريب'])
</div>
@if (! $model['real'])
    <div class="alert err">النموذج مدرب حالياً على بيانات اصطناعية مبنية على افتراضات، وليس على مرضى المركز. أرقامه للتجربة ولا تعكس دقته الفعلية.</div>
@endif
<div class="card">
    <p>نوع النموذج: انحدار لوجستي - آخر تدريب {{ $model['trained_at'] }} - سجلات اصطناعية {{ $model['synthetic'] }} - سجلات المركز المستخدمة {{ $model['real'] }}</p>
    <p>المتوفر في المركز: {{ $shows }} حضور و{{ $absences }} غياب. تدخل في التدريب عند بلوغ {{ $minReal }} سجل منها {{ $minEach }} على الأقل من كل نوع.</p>
    <p class="muted">لا يستخدم النموذج الجنس أو العمر أو التشخيص أو الأمراض أو التأمين أو العنوان.</p>
</div>
<div class="grid" style="margin-bottom:18px">
    <div class="stat t0"><span>AUC (التمييز)<b>{{ $m['auc'] ?? '-' }}</b></span></div>
    <div class="stat t1"><span>الدقة<b>{{ round($m['accuracy'] * 100) }}%</b></span></div>
    <div class="stat t2"><span>دقة توقع "الجميع سيحضر"<b>{{ round($m['baseline_accuracy'] * 100) }}%</b></span></div>
    <div class="stat t3"><span>Brier (الأقل أفضل)<b>{{ $m['brier'] }}</b></span></div>
</div>
<p class="muted">قيست على {{ $m['n'] }} موعد لم تدخل في التدريب ({{ $model['metrics_on'] }}).</p>
<div class="cols">
    <div class="card">
        <h2>أوزان العوامل</h2>
        @foreach (\App\Support\Ai\NoShowModel::FEATURES as $key => $label)
            @php $w = $model['weights'][$key]; @endphp
            <div class="bar-row wide"><span>{{ $label }}</span><div class="track"><i style="width: {{ round(abs($w) / $max * 100) }}%; @if ($w < 0) background:#64748b @endif"></i></div><b dir="ltr">{{ sprintf('%+.2f', $w) }}</b></div>
        @endforeach
        <p class="muted">الموجب يرفع احتمال الغياب والسالب (رمادي) يخفضه.</p>
    </div>
    <div class="card">
        <h2>المعايرة: المتوقع مقابل الفعلي</h2>
        <table><thead><tr><th>متوسط المتوقع</th><th>الغياب الفعلي</th><th>عدد المواعيد</th></tr></thead>
            <tbody>@foreach ($m['calibration'] as $bin)<tr><td>{{ round($bin['predicted'] * 100) }}%</td><td>{{ round($bin['actual'] * 100) }}%</td><td>{{ $bin['n'] }}</td></tr>@endforeach</tbody>
        </table>
    </div>
</div>
@endsection
