@extends('layouts.app')
@section('title', 'حجز موعد')
@section('content')
@php $pid = request('patient_id', old('patient_id', $appointment->patient_id)); @endphp
<div class="card">
    <h1>{{ $appointment->exists ? 'تعديل موعد' : 'حجز موعد' }}</h1>
    @include('partials.slot-picker', [
        'action' => $appointment->exists ? route('appointments.edit', $appointment) : route('appointments.create'),
        'keep' => $appointment->exists ? [] : ['patient_id' => $pid],
    ])
</div>
@if ($doctorId)
    <div class="card">
        @if ($slots)
            <form method="POST" action="{{ $appointment->exists ? route('appointments.update', $appointment) : route('appointments.store') }}">
                @csrf
                @if ($appointment->exists) @method('PUT') @endif
                <input type="hidden" name="doctor_id" value="{{ $doctorId }}">
                <input type="hidden" name="date" value="{{ $date }}">
                <input type="hidden" name="visit_type" value="{{ $visitType }}">
                <div class="field">
                    <label>المريض <a href="{{ route('patients.create') }}">(إضافة مريض جديد)</a></label>
                    <select name="patient_id" required>
                        <option value="">— اختر المريض —</option>
                        @foreach ($patients as $patient)
                            <option value="{{ $patient->id }}" @selected($pid == $patient->id)>{{ $patient->name }} - {{ $patient->phone }}</option>
                        @endforeach
                    </select>
                </div>
                @include('partials.slots', ['current' => $appointment->exists ? $appointment->hhmm() : null])
                <div class="field"><label>ملاحظات</label><textarea name="notes">{{ old('notes', $appointment->notes) }}</textarea></div>
                <button class="btn">حفظ الموعد</button>
            </form>
        @else
            <p>لا توجد مواعيد متاحة لهذا الطبيب في هذا التاريخ.</p>
        @endif
    </div>
@endif
@endsection
