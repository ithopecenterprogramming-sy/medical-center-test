@extends('layouts.print')
@section('title', \App\Models\MedicalReport::TYPES[$report->type])
@section('content')
@php $a = $report->appointment; @endphp
<p>المريض: {{ $a->patient->name }} - تاريخ الزيارة: {{ $a->date->format('Y-m-d') }}</p>
@if ($report->type === 'sick_leave')<p><b>إجازة مرضية لمدة {{ $report->days }} يوم اعتباراً من {{ $report->from_date->format('Y-m-d') }}</b></p>@endif
<p class="pre">{{ $report->content }}</p>
<div class="signature">{{ $a->doctor->name }}<br><span class="muted">{{ $a->doctor->specialties->pluck('name')->join('، ') }}</span></div>
@endsection
