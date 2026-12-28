@extends('layouts.app')
@section('title', 'المواعيد')
@section('content')
<div class="bar"><h1>المواعيد</h1><div class="actions"><a class="btn gray" href="{{ route('appointments.calendar') }}">التقويم</a><a class="btn" href="{{ route('appointments.create') }}">حجز موعد</a></div></div>
<form class="filters card">
    <input name="q" value="{{ request('q') }}" placeholder="اسم المريض أو هاتفه">
    <input type="date" name="date" value="{{ request('date') }}">
    <select name="status">
        <option value="">كل الحالات</option>
        @foreach (\App\Models\Appointment::STATUSES as $key => $label)
            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="doctor_id">
        <option value="">كل الأطباء</option>
        @foreach ($doctors as $doctor)
            <option value="{{ $doctor->id }}" @selected(request('doctor_id') == $doctor->id)>{{ $doctor->name }}</option>
        @endforeach
    </select>
    <button class="btn gray">تصفية</button>
</form>
<div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>التاريخ</th><th>الوقت</th><th>المريض</th><th>الطبيب</th><th>العيادة</th><th>الحالة</th><th>خطر الغياب</th><th></th></tr></thead>
        <tbody>
        @forelse ($appointments as $a)
            <tr>
                <td>{{ $a->id }}</td>
                <td>{{ $a->date->format('Y-m-d') }}</td>
                <td>{{ $a->hhmm() }}</td>
                <td>{{ $a->patient->name }}<div class="muted">{{ $a->patient->phone }}</div></td>
                <td>{{ $a->doctor->name }}</td>
                <td>{{ $a->clinic->name }}</td>
                <td>@include('partials.status', ['appointment' => $a])</td>
                <td>@isset($risks[$a->id])<a href="{{ route('risk.show', $a) }}" class="badge risk-{{ $risks[$a->id]['level'] }}">{{ round($risks[$a->id]['p'] * 100) }}%</a>@endisset</td>
                <td>
                    <div class="actions">
                        @include('partials.appointment-actions')
                        @if (in_array($a->status, ['pending', 'booked', 'cancelled']))
                            @include('partials.delete', ['action' => route('appointments.destroy', $a)])
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="muted">لا توجد مواعيد.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $appointments->links('partials.pagination') }}
@endsection
