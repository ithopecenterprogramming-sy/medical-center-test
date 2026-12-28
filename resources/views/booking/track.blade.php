@extends('layouts.app')
@section('title', 'متابعة موعد')
@section('content')
<div class="hero narrow"><h1>متابعة موعدك</h1><p>أدخل رمز المتابعة ورقم الهاتف المستخدم في الحجز.</p></div>
<div class="card narrow">
    <form method="POST" action="{{ route('booking.track') }}">
        @csrf
        <div class="field"><label>رمز المتابعة</label><input name="code" dir="ltr" value="{{ old('code', request('code')) }}" required></div>
        <div class="field"><label>رقم الهاتف</label><input name="phone" dir="ltr" inputmode="tel" value="{{ old('phone', request('phone')) }}" required></div>
        <button class="btn">بحث</button>
    </form>
</div>
@if ($appointment)
    <div class="card narrow">
        <h2>تفاصيل الموعد</h2>
        <p>{{ $appointment->date->format('Y-m-d') }} الساعة {{ $appointment->hhmm() }} - {{ $appointment->doctor->name }} - {{ $appointment->clinic->name }}</p>
        <p>@include('partials.status')</p>
        @if ($appointment->confirmed_at)<p class="badge completed">أكدت حضورك</p>@endif
        @if ($appointment->cancellableByPatient() && ! $appointment->confirmed_at)
            <form method="POST" action="{{ route('booking.confirm') }}" style="margin-bottom:8px">
                @csrf
                <input type="hidden" name="code" value="{{ request('code') }}">
                <input type="hidden" name="phone" value="{{ request('phone') }}">
                <button class="btn green">سأحضر - تأكيد الحضور</button>
            </form>
        @endif
        @if ($appointment->cancellableByPatient())
            <form method="POST" action="{{ route('booking.cancel') }}" data-confirm="إلغاء الموعد؟">
                @csrf
                <input type="hidden" name="code" value="{{ request('code') }}">
                <input type="hidden" name="phone" value="{{ request('phone') }}">
                <button class="btn red">إلغاء الموعد</button>
            </form>
        @endif
    </div>
@endif
@endsection
