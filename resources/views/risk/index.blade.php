@extends('layouts.app')
@section('title', 'مخاطر الغياب')
@section('content')
<div class="bar">
    <h1>مخاطر الغياب والجدولة التكيفية</h1>
    <form class="filters">
        <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()">
        <select name="doctor_id" onchange="this.form.submit()"><option value="">كل الأطباء</option>
            @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(request('doctor_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
    </form>
</div>
@if ($unrecorded)
    <div class="alert err">
        يوجد {{ $unrecorded }} موعد من أيام سابقة ما زال "محجوز". سجل حضور من حضر، ثم سجل الباقي غياباً ليتعلم النموذج منه.
        @include('partials.post', ['action' => route('risk.absent'), 'label' => 'تسجيلها كغياب', 'class' => 'gray', 'confirm' => 'تسجيل كل المواعيد السابقة غير المحضورة كغياب؟'])
    </div>
@endif
<div class="table-wrap">
    <table>
        <thead><tr><th>الوقت</th><th>المريض</th><th>الطبيب</th><th>لن يحضر</th><th>سيحضر</th><th>التوقع</th><th>القرار المقترح</th><th></th></tr></thead>
        <tbody>
        @forelse ($appointments as $a)
            @php $risk = $risks[$a->id]; @endphp
            <tr>
                <td>{{ $a->hhmm() }} @if ($a->is_overbook)<span class="badge pending">مزدوج</span>@endif</td>
                <td>{{ $a->patient->name }}<div class="muted" dir="ltr">{{ $a->patient->phone }}</div></td>
                <td>{{ $a->doctor->name }}</td>
                <td><span class="badge risk-{{ $risk['level'] }}">{{ round($risk['p'] * 100) }}%</span></td>
                <td>{{ 100 - round($risk['p'] * 100) }}%</td>
                <td>{{ $risk['p'] >= 0.5 ? 'لن يحضر' : 'سيحضر' }}</td>
                <td>@foreach ($risk['decisions'] as $key => [$label, $reason])@if ($key !== 'no_overbook')<div title="{{ $reason }}">• {{ $label }}</div>@endif @endforeach</td>
                <td><a class="btn sm" href="{{ route('risk.show', $a) }}">لماذا؟</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">لا توجد مواعيد في هذا التاريخ.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
