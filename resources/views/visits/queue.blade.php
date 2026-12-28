@extends('layouts.app')
@section('title', 'قائمة اليوم')
@section('content')
<div class="bar"><h1>قائمة اليوم - {{ today()->format('Y-m-d') }}</h1><a class="btn gray" href="{{ route('queue') }}">تحديث</a></div>
<div class="table-wrap">
    <table>
        <thead><tr><th>الدور</th><th>الوقت</th><th>المريض</th><th>الطبيب</th><th>العيادة</th><th>الوصول</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        @forelse ($appointments as $a)
            <tr>
                <td><b>{{ $a->queue_number }}</b></td>
                <td>{{ $a->hhmm() }}</td>
                <td><a href="{{ auth()->user()->role === 'doctor' || auth()->user()->hasRole('admin', 'receptionist', 'nurse') ? route('patients.show', $a->patient_id) : '#' }}">{{ $a->patient->name }}</a></td>
                <td>{{ $a->doctor->name }}</td>
                <td>{{ $a->clinic->name }}</td>
                <td>{{ $a->arrived_at?->format('H:i') }}</td>
                <td>@include('partials.status', ['appointment' => $a])</td>
                <td>
                    <div class="actions">
                        @include('partials.appointment-actions')
                        @if (auth()->user()->hasRole('nurse', 'admin') && in_array($a->status, ['waiting', 'with_doctor']))
                            <a class="btn sm" href="{{ route('visits.vitals', $a) }}">العلامات الحيوية</a>
                        @endif
                        @if (auth()->user()->hasRole('nurse', 'doctor', 'admin') && $a->status === 'waiting')
                            @include('partials.post', ['action' => route('visits.enter', $a), 'label' => 'إدخال للطبيب', 'class' => 'green'])
                        @endif
                        @if (auth()->user()->hasRole('doctor', 'admin') && in_array($a->status, ['with_doctor', 'completed']))
                            <a class="btn sm" href="{{ route('visits.show', $a) }}">الزيارة</a>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">لا توجد مواعيد اليوم.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
