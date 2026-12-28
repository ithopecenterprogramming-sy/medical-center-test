@extends('layouts.print')
@section('title', 'وصفة طبية')
@section('content')
<p>المريض: {{ $appointment->patient->name }} - التاريخ: {{ $appointment->date->format('Y-m-d') }}</p>
<table>
    <thead><tr><th>الدواء</th><th>الكمية</th><th>الجرعة</th><th>التكرار</th><th>المدة</th><th>تعليمات</th></tr></thead>
    <tbody>@foreach ($appointment->prescriptions as $rx)<tr><td>{{ $rx->medicine }}</td><td>{{ $rx->quantity }}</td><td>{{ $rx->dosage }}</td><td>{{ $rx->frequency }}</td><td>{{ $rx->duration }}</td><td>{{ $rx->instructions }}</td></tr>@endforeach</tbody>
</table>
<div class="signature">{{ $appointment->doctor->name }}<br><span class="muted">{{ $appointment->doctor->specialties->pluck('name')->join('، ') }}</span></div>
@endsection
