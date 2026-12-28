@extends('layouts.app')
@section('title', 'طلب')
@section('content')
<div class="card narrow">
    <h1>طلب رقم {{ $order->id }} - {{ $order->test->name }}</h1>
    <p>المريض: {{ $order->appointment->patient->name }}</p>
    <p>الطبيب: {{ $order->appointment->doctor->name }}</p>
    <p>ملاحظات الطبيب: {{ $order->notes ?? '-' }}</p>
    <p>الحالة: <span class="badge {{ $order->status }}">{{ \App\Models\TestOrder::STATUSES[$order->status] }}</span></p>
    @if ($order->technician)<p>الفني: {{ $order->technician->name }}</p>@endif
    @if ($order->result_file)<p><a href="{{ route('orders.file', $order) }}" target="_blank">عرض المرفق</a></p>@endif

    @if (auth()->user()->role === 'admin')
        @if ($order->results->isNotEmpty()) @include('partials.results-table', ['results' => $order->results]) @endif
        <p class="pre">النتيجة: {{ $order->result ?? '-' }}</p>
    @else
        <form method="POST" action="{{ route('orders.result', $order) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @foreach ($order->test->parameters as $param)
                <div class="field"><label>{{ $param->name }} <span class="muted">{{ $param->unit }} @if ($param->min_value !== null || $param->max_value !== null)(<bdi dir="ltr">{{ $param->min_value !== null ? (float) $param->min_value : '' }} - {{ $param->max_value !== null ? (float) $param->max_value : '' }}</bdi>)@endif</span></label>
                    <input type="number" step="0.001" name="values[{{ $param->id }}]" value="{{ old('values.'.$param->id, ($v = $order->results->firstWhere('name', $param->name)) ? (float) $v->value : '') }}"></div>
            @endforeach
            <div class="field"><label>{{ $order->test->parameters->isEmpty() ? 'النتيجة' : 'ملاحظات' }}</label><textarea name="result" @required($order->test->parameters->isEmpty())>{{ old('result', $order->result) }}</textarea></div>
            <div class="field"><label>مرفق (صورة أو PDF حتى 10MB)</label><input type="file" name="file" accept=".jpg,.jpeg,.png,.pdf"></div>
            <button class="btn">إرسال النتيجة</button>
        </form>
    @endif
    <p>@if ($order->status === 'completed')<a href="{{ route('orders.print', $order) }}" target="_blank">طباعة التقرير</a> - @endif<a href="{{ route('orders.index') }}">رجوع</a></p>
</div>
@endsection
