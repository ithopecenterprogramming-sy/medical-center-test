@extends('layouts.app')
@section('title', 'التقارير')
@section('content')
<div class="bar">
    <h1>التقارير</h1>
    <div class="actions no-print">
        <a class="btn sm gray" href="{{ route('reports.export', ['type' => 'payments', 'from' => $from, 'to' => $to]) }}">تصدير الدفعات CSV</a>
        <a class="btn sm gray" href="{{ route('reports.export', ['type' => 'appointments', 'from' => $from, 'to' => $to]) }}">تصدير المواعيد CSV</a>
        <button class="btn sm gray" onclick="print()">طباعة</button>
    </div>
</div>
<form class="filters card no-print">
    <label style="margin:0">من</label><input type="date" name="from" value="{{ $from }}">
    <label style="margin:0">إلى</label><input type="date" name="to" value="{{ $to }}">
    <button class="btn">عرض</button>
</form>
<div class="grid" style="margin-bottom:18px">
    @foreach ($totals as $label => $value)
        <div class="stat t{{ $loop->index }}"><span class="ico">@include('partials.icon', ['name' => ['money', 'receipt', 'chart', 'calendar'][$loop->index]])</span><span>{{ $label }}<b>{{ $value }}</b></span></div>
    @endforeach
</div>
<div class="cols">
    @foreach (['التحصيل اليومي' => $revenueByDay, 'المواعيد حسب الحالة' => $byStatus, 'المواعيد حسب الطبيب' => $byDoctor, 'المصاريف حسب التصنيف' => $byCategory, 'الفحوصات الأكثر طلباً' => $topTests] as $title => $data)
        <div class="card"><h2>{{ $title }}</h2>@include('partials.bars', ['data' => $data])</div>
    @endforeach
</div>
@endsection
