@extends('layouts.app')
@section('title', 'حجز موعد عن بعد')
@section('content')
<div class="hero narrow">
    <h1>حجز موعد عن بعد</h1>
    <p>اختر الطبيب والتاريخ ثم الوقت المناسب، وسيؤكد الاستقبال موعدك.</p>
</div>
<div class="card narrow">
    @include('partials.slot-picker', ['action' => route('booking.create')])
</div>
@if ($doctorId)
    <div class="card narrow">
        @if ($slots)
            <form method="POST" action="{{ route('booking.store') }}">
                @csrf
                <input type="hidden" name="doctor_id" value="{{ $doctorId }}">
                <input type="hidden" name="date" value="{{ $date }}">
                @include('partials.slots')
                <div class="field"><label>الاسم الثلاثي</label><input name="name" value="{{ old('name') }}" required></div>
                <div class="field"><label>رقم الهاتف</label><input name="phone" value="{{ old('phone') }}" inputmode="tel" dir="ltr" required></div>
                <div class="field"><label>ملاحظات</label><textarea name="notes">{{ old('notes') }}</textarea></div>
                <button class="btn">إرسال طلب الحجز</button>
            </form>
        @else
            <p>لا توجد مواعيد متاحة لهذا الطبيب في هذا التاريخ.</p>
        @endif
    </div>
@endif
@endsection
