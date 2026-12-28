@extends('layouts.app')
@section('title', 'الفواتير')
@section('content')
<div class="bar">
    <h1>الفواتير</h1>
    <span class="badge waiting">إجمالي المستحق: {{ number_format($outstanding, 2) }} {{ \App\Models\Setting::get('currency') }}</span>
</div>
<form class="filters card">
    <input name="q" value="{{ request('q') }}" placeholder="رقم الفاتورة أو اسم المريض">
    <select name="status">
        <option value="">كل الحالات</option>
        <option value="due" @selected(request('status') === 'due')>غير المسددة (كلياً أو جزئياً)</option>
        @foreach (\App\Models\Invoice::STATUSES as $key => $label)
            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="btn gray">تصفية</button>
</form>
<div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>التاريخ</th><th>المريض</th><th>المطلوب</th><th>المدفوع</th><th>المتبقي</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        @forelse ($invoices as $invoice)
            <tr>
                <td>{{ $invoice->id }}</td>
                <td>{{ $invoice->created_at->format('Y-m-d') }}</td>
                <td>{{ $invoice->patient->name }}</td>
                <td>{{ number_format($invoice->total, 2) }}</td>
                <td>{{ number_format($invoice->paid, 2) }}</td>
                <td>{{ number_format($invoice->due(), 2) }}</td>
                <td><span class="badge {{ $invoice->status }}">{{ \App\Models\Invoice::STATUSES[$invoice->status] }}</span></td>
                <td><a class="btn sm" href="{{ route('invoices.show', $invoice) }}">فتح</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">لا توجد فواتير. تُنشأ من ملف المريض أو قائمة اليوم.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $invoices->links('partials.pagination') }}
@endsection
