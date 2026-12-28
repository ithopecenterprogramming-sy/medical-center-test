@extends('layouts.app')
@section('title', 'تسجيل الدخول')
@section('content')
<div class="auth">
    <div class="art">
        <img src="{{ asset('img/logo.svg') }}" alt="">
        <h2>{{ \App\Models\Setting::get('center_name') }}</h2>
        <p>بوابة الموظفين</p>
    </div>
    <div class="form">
    <h1>تسجيل الدخول</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="field"><label for="email">البريد الإلكتروني</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus></div>
        <div class="field"><label for="password">كلمة المرور</label><input id="password" type="password" name="password" required></div>
        <div class="field"><label><input type="checkbox" name="remember" value="1"> تذكرني</label></div>
        <button class="btn">دخول</button>
        <a href="{{ route('booking.create') }}">حجز موعد كمريض</a>
    </form>
    </div>
</div>
@endsection
