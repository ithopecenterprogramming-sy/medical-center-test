@extends('layouts.app')
@section('title', 'الطلبات')
@section('content')
<div class="bar">
    <h1>طلبات المخبر والأشعة</h1>
    <form class="filters">
        <select name="status" onchange="this.form.submit()">
            <option value="">كل الحالات</option>
            @foreach (\App\Models\TestOrder::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>التاريخ</th><th>المريض</th><th>الطبيب</th><th>الطلب</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td>{{ $order->id }}</td>
                <td>{{ $order->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $order->appointment->patient->name }}</td>
                <td>{{ $order->appointment->doctor->name }}</td>
                <td>{{ $order->test->name }}</td>
                <td><span class="badge {{ $order->status }}">{{ \App\Models\TestOrder::STATUSES[$order->status] }}</span></td>
                <td>
                    <div class="actions">
                        @if ($order->status === 'pending' && auth()->user()->role !== 'admin')
                            @include('partials.post', ['action' => route('orders.start', $order), 'label' => 'استلام', 'class' => 'green'])
                        @endif
                        <a class="btn sm" href="{{ route('orders.show', $order) }}">فتح</a>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">لا توجد طلبات.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $orders->links('partials.pagination') }}
@endsection
