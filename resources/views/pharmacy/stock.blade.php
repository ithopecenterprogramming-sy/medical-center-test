@extends('layouts.app')
@section('title', 'المخزون')
@section('content')
<div class="bar"><h1>مخزون {{ $medicine->name }} <span class="badge completed">{{ $medicine->usableStock() }} {{ $medicine->unit }}</span></h1><a class="btn gray" href="{{ route('medicines.index') }}">رجوع</a></div>
<div class="card">
    <h2>إدخال كمية</h2>
    <form class="inline-form" method="POST" action="{{ route('medicines.batches.store', $medicine) }}">
        @csrf
        <input type="number" name="quantity" min="1" placeholder="الكمية" required style="width:130px">
        <input name="batch_number" placeholder="رقم الدفعة" style="width:180px">
        <label style="margin:0">تاريخ الانتهاء</label>
        <input type="date" name="expiry_date" min="{{ today()->addDay()->format('Y-m-d') }}" style="width:180px">
        <button class="btn">إضافة</button>
    </form>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>رقم الدفعة</th><th>الانتهاء</th><th>الكمية</th><th></th></tr></thead>
        <tbody>
        @forelse ($batches as $b)
            <tr><td>{{ $b->batch_number ?? '-' }}</td>
                <td>{{ $b->expiry_date?->format('Y-m-d') ?? '-' }} @if ($b->expiry_date?->lt(today()))<span class="badge cancelled">منتهية</span>@endif</td>
                <td>{{ $b->quantity }}</td>
                <td>@include('partials.post', ['action' => route('batches.discard', $b), 'label' => 'إتلاف', 'class' => 'red', 'confirm' => 'إتلاف كامل كمية الدفعة؟'])</td></tr>
        @empty <tr><td colspan="4" class="muted">لا توجد كميات.</td></tr> @endforelse
        </tbody>
    </table>
</div>
<div class="card">
    <h2>آخر الحركات</h2>
    @forelse ($movements as $m)
        <div class="list-row"><span>{{ $m->created_at->format('Y-m-d H:i') }} - {{ $m->reason }} <small class="muted">{{ $m->user?->name }}</small></span><b dir="ltr">{{ sprintf('%+d', $m->quantity) }}</b></div>
    @empty <p class="muted">لا توجد حركات.</p> @endforelse
</div>
@endsection
