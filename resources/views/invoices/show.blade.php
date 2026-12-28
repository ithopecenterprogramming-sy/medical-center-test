@extends('layouts.app')
@section('title', 'فاتورة')
@section('content')
@php
    $open = $invoice->status !== 'cancelled';
    $unpaidYet = $open && $invoice->payments->isEmpty();
    $manager = auth()->user()->hasRole('admin', 'accountant');
    $currency = \App\Models\Setting::get('currency');
@endphp
<div class="bar">
    <h1>فاتورة #{{ $invoice->id }} - <a href="{{ route('patients.show', $invoice->patient) }}">{{ $invoice->patient->name }}</a></h1>
    <div class="actions">
        <span class="badge {{ $invoice->status }}">{{ \App\Models\Invoice::STATUSES[$invoice->status] }}</span>
        <a class="btn sm gray" href="{{ route('invoices.print', $invoice) }}" target="_blank">طباعة</a>
        @if ($unpaidYet && $manager)
            @include('partials.post', ['action' => route('invoices.cancel', $invoice), 'label' => 'إلغاء الفاتورة', 'class' => 'red', 'confirm' => 'إلغاء الفاتورة؟'])
        @endif
    </div>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>البند</th><th>الكمية</th><th>السعر</th><th>المجموع</th><th></th></tr></thead>
        <tbody>
        @forelse ($invoice->items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ number_format($item->unit_price, 2) }}</td>
                <td>{{ number_format($item->quantity * $item->unit_price, 2) }}</td>
                <td>@if ($unpaidYet && ! str_starts_with((string) $item->source_key, 'rx:'))@include('partials.delete', ['action' => route('invoices.items.destroy', $item)])@endif</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">لا توجد بنود.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="cols">
    <div class="card">
        <h2>المجاميع</h2>
        <div class="list-row"><span>المجموع</span><b>{{ number_format($invoice->subtotal, 2) }}</b></div>
        <div class="list-row"><span>الخصم</span><b>{{ number_format($invoice->discount, 2) }}</b></div>
        <div class="list-row"><span>تغطية التأمين @if ($invoice->insurer)({{ $invoice->insurer->name }} {{ $invoice->coverage_percent }}%)@endif</span><b>{{ number_format($invoice->insurance_amount, 2) }}</b></div>
        <div class="list-row"><span>المطلوب من المريض</span><b>{{ number_format($invoice->total, 2) }} {{ $currency }}</b></div>
        <div class="list-row"><span>المدفوع</span><b>{{ number_format($invoice->paid, 2) }}</b></div>
        <div class="list-row"><span>المتبقي</span><b>{{ number_format($invoice->due(), 2) }} {{ $currency }}</b></div>
    </div>
    @if ($open)
        <div class="card">
            <h2>إضافة خدمة</h2>
            <form class="inline-form" method="POST" action="{{ route('invoices.items.store', $invoice) }}">
                @csrf
                <select name="service_id" required style="flex:1">
                    <option value="">— اختر الخدمة —</option>
                    @foreach ($services as $service)<option value="{{ $service->id }}">{{ $service->name }} ({{ number_format($service->price, 2) }})</option>@endforeach
                </select>
                <input type="number" name="quantity" value="1" min="1" style="width:90px">
                <button class="btn">إضافة</button>
            </form>
            @if ($unpaidYet && $manager)
                <h2 style="margin-top:20px">الخصم</h2>
                <form class="inline-form" method="POST" action="{{ route('invoices.discount', $invoice) }}">
                    @csrf @method('PUT')
                    <input type="number" step="0.01" min="0" name="discount" value="{{ $invoice->discount }}" style="flex:1">
                    <button class="btn gray">تطبيق</button>
                </form>
            @endif
            @if ($invoice->due() > 0)
                <h2 style="margin-top:20px">تسجيل دفعة</h2>
                <form class="inline-form" method="POST" action="{{ route('invoices.pay', $invoice) }}">
                    @csrf
                    <input type="number" step="0.01" min="0.01" max="{{ $invoice->due() }}" name="amount" value="{{ $invoice->due() }}" style="flex:1" required>
                    <select name="method" style="width:auto">
                        @foreach (\App\Models\Payment::METHODS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                    <button class="btn green">قبض</button>
                </form>
            @endif
        </div>
    @endif
    @if ($invoice->payments->isNotEmpty())
        <div class="card">
            <h2>الدفعات</h2>
            @foreach ($invoice->payments as $payment)
                <div class="list-row">
                    <span>{{ $payment->created_at->format('Y-m-d H:i') }}<small class="muted"> - {{ \App\Models\Payment::METHODS[$payment->method] }} - {{ $payment->receiver?->name }}</small></span>
                    <b>{{ number_format($payment->amount, 2) }}</b>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
