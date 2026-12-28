@extends('layouts.app')
@section('title', 'العلامات الحيوية')
@section('content')
<div class="card narrow">
    <h1>العلامات الحيوية - {{ $appointment->patient->name }}</h1>
    <form method="POST" action="{{ route('visits.vitals.save', $appointment) }}">
        @csrf
        @method('PUT')
        <div class="field"><label>ضغط الدم</label><input name="blood_pressure" dir="ltr" placeholder="120/80" value="{{ old('blood_pressure', $appointment->blood_pressure) }}"></div>
        <div class="field"><label>الحرارة (°C)</label><input type="number" step="0.1" name="temperature" value="{{ old('temperature', $appointment->temperature) }}"></div>
        <div class="field"><label>النبض</label><input type="number" name="pulse" value="{{ old('pulse', $appointment->pulse) }}"></div>
        <div class="field"><label>الوزن (كغ)</label><input type="number" step="0.1" name="weight" value="{{ old('weight', $appointment->weight) }}"></div>
        <button class="btn">حفظ</button>
        <a class="btn gray" href="{{ route('queue') }}">رجوع</a>
    </form>
</div>
@endsection
