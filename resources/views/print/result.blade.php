@extends('layouts.print')
@section('title', 'نتيجة '.$order->test->name)
@section('content')
<p>المريض: {{ $order->appointment->patient->name }} - الطبيب: {{ $order->appointment->doctor->name }} - التاريخ: {{ $order->completed_at?->format('Y-m-d') }}</p>
@if ($order->results->isNotEmpty()) @include('partials.results-table', ['results' => $order->results]) @endif
@if ($order->result)<p class="pre">{{ $order->result }}</p>@endif
<div class="signature">{{ $order->technician?->name }}</div>
@endsection
