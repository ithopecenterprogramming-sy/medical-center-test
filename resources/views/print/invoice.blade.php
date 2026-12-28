@extends('layouts.print')
@section('title', 'فاتورة #'.$invoice->id)
@section('content')
<p>المريض: {{ $invoice->patient->name }} - التاريخ: {{ $invoice->created_at->format('Y-m-d') }}</p>
@if ($invoice->status === 'cancelled')<div class="alert err">فاتورة ملغاة</div>@endif
<table>
    <thead><tr><th>البند</th><th>الكمية</th><th>السعر</th><th>المجموع</th></tr></thead>
    <tbody>@foreach ($invoice->items as $i)<tr><td>{{ $i->description }}</td><td>{{ $i->quantity }}</td><td>{{ number_format($i->unit_price, 2) }}</td><td>{{ number_format($i->quantity * $i->unit_price, 2) }}</td></tr>@endforeach</tbody>
</table>
<p>المجموع: {{ number_format($invoice->subtotal, 2) }}<br>الخصم: {{ number_format($invoice->discount, 2) }}<br>
@if ($invoice->insurer)تغطية {{ $invoice->insurer->name }}: {{ number_format($invoice->insurance_amount, 2) }}<br>@endif
<b>المطلوب: {{ number_format($invoice->total, 2) }} {{ \App\Models\Setting::get('currency') }}</b><br>
المدفوع: {{ number_format($invoice->paid, 2) }} - المتبقي: {{ number_format($invoice->due(), 2) }}</p>
@endsection
