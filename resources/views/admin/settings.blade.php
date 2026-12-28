@extends('layouts.app')
@section('title', 'الإعدادات')
@section('content')
<div class="card narrow">
    <h1>الإعدادات</h1>
    <form method="POST" action="{{ route('settings.save') }}">
        @csrf @method('PUT')
        @foreach (\App\Models\Setting::KEYS as $key => [$label, $default])
            <div class="field"><label>{{ $label }}</label><input name="{{ $key }}" value="{{ old($key, \App\Models\Setting::get($key)) }}"></div>
        @endforeach
        <button class="btn">حفظ</button>
    </form>
    <p class="muted">شاشة صالة الانتظار: <a href="{{ route('display') }}" target="_blank">{{ route('display') }}</a></p>
</div>
@endsection
