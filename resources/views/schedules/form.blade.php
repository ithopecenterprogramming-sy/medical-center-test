@extends('layouts.app')
@section('title', 'دوام')
@section('content')
<div class="card narrow">
    <h1>{{ $schedule->exists ? 'تعديل دوام' : 'إضافة دوام' }}</h1>
    <form method="POST" action="{{ $schedule->exists ? route('schedules.update', $schedule) : route('schedules.store') }}">
        @csrf
        @if ($schedule->exists) @method('PUT') @endif
        <div class="field">
            <label>الطبيب</label>
            <select name="doctor_id" required>
                @foreach ($doctors as $doctor)
                    <option value="{{ $doctor->id }}" @selected(old('doctor_id', $schedule->doctor_id) == $doctor->id)>{{ $doctor->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>العيادة</label>
            <select name="clinic_id" required>
                @foreach ($clinics as $clinic)
                    <option value="{{ $clinic->id }}" @selected(old('clinic_id', $schedule->clinic_id) == $clinic->id)>{{ $clinic->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>اليوم</label>
            <select name="day_of_week" required>
                @foreach (\App\Models\DoctorSchedule::DAYS as $key => $day)
                    <option value="{{ $key }}" @selected((string) old('day_of_week', $schedule->day_of_week ?? 6) === (string) $key)>{{ $day }}</option>
                @endforeach
            </select>
        </div>
        <div class="field"><label>من</label><input type="time" name="start_time" value="{{ old('start_time', substr($schedule->start_time ?? '09:00', 0, 5)) }}" required></div>
        <div class="field"><label>إلى</label><input type="time" name="end_time" value="{{ old('end_time', substr($schedule->end_time ?? '14:00', 0, 5)) }}" required></div>
        <div class="field"><label>مدة الموعد (دقيقة)</label><input type="number" name="slot_minutes" min="5" max="120" value="{{ old('slot_minutes', $schedule->slot_minutes) }}" required></div>
        <button class="btn">حفظ</button>
        <a class="btn gray" href="{{ route('schedules.index') }}">رجوع</a>
    </form>
</div>
@endsection
