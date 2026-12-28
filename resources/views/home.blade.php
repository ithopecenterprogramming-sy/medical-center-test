@extends('layouts.app')
@section('title', 'الرئيسية')
@section('content')
@php
    $user = auth()->user();
    $months = [1 => 'كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];
    $weekdays = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    $shortcuts = array_filter([
        ['حجز موعد جديد', 'appointments.create', ['admin', 'receptionist']],
        ['إضافة مريض', 'patients.create', ['admin', 'receptionist']],
        ['قائمة اليوم', 'queue', ['admin', 'receptionist', 'nurse', 'doctor']],
        ['طلبات الفحص', 'orders.index', ['lab_tech', 'radiology_tech']],
        ['صرف الوصفات', 'pharmacy.index', ['pharmacist']],
        ['الأدوية والمخزون', 'medicines.index', ['pharmacist']],
        ['الفواتير', 'invoices.index', ['accountant', 'receptionist']],
        ['التقارير المالية', 'reports.index', ['admin', 'accountant']],
    ], fn ($s) => $user->hasRole(...$s[2]));
    $daily = $user->hasRole('admin', 'receptionist', 'nurse', 'doctor');
@endphp
<div class="board-head">
    <div>
        <h1>لوحة المتابعة</h1>
        <p>{{ $user->name }}، {{ $user->roleName() }}</p>
    </div>
    <p>{{ $weekdays[today()->dayOfWeek] }} {{ today()->day }} {{ $months[today()->month] }} {{ today()->year }}</p>
</div>

<div class="figures">
    @foreach ($cards as [$label, $count, $url])
        <a href="{{ $url }}">{{ $label }}<b>{{ $count }}</b></a>
    @endforeach
</div>

<div class="board">
    <div>
        @if ($daily)
            <section class="panel">
                <h2>مواعيد اليوم <a href="{{ route('queue') }}">عرض الكل</a></h2>
                @if ($upcoming->isEmpty())
                    <div class="empty">لا توجد مواعيد قادمة لهذا اليوم.</div>
                @else
                    <div style="overflow-x:auto">
                        <table>
                            <thead><tr><th>الوقت</th><th>المريض</th><th>الطبيب</th><th>الحالة</th></tr></thead>
                            <tbody>
                            @foreach ($upcoming as $a)
                                <tr>
                                    <td><b>{{ $a->hhmm() }}</b></td>
                                    <td>{{ $a->patient->name }}</td>
                                    <td>{{ $a->doctor->name }}</td>
                                    <td>@include('partials.status', ['appointment' => $a])</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
        @foreach ($charts as $title => $data)
            <section class="panel">
                <h2>{{ $title }}</h2>
                <div class="body">@include('partials.columns', ['data' => $data])</div>
            </section>
        @endforeach
    </div>
    <aside>
        @if ($shortcuts)
            <section class="panel">
                <h2>الوصول السريع</h2>
                <div class="shortcuts">
                    @foreach ($shortcuts as [$label, $route])<a href="{{ route($route) }}">{{ $label }}</a>@endforeach
                </div>
            </section>
        @endif
        <section class="panel">
            <h2>الإشعارات <a href="{{ route('notices.index') }}">كلها</a></h2>
            @if ($notices->isEmpty())
                <div class="empty">لا توجد إشعارات جديدة.</div>
            @else
                <div class="body">
                    @foreach ($notices as $notice)
                        <form class="list-row" method="POST" action="{{ route('notices.open', $notice) }}">
                            @csrf
                            <span>{{ $notice->title }}<small class="muted"> - {{ $notice->created_at->format('m-d H:i') }}</small></span>
                            <button class="btn sm gray">فتح</button>
                        </form>
                    @endforeach
                </div>
            @endif
        </section>
    </aside>
</div>
@endsection
