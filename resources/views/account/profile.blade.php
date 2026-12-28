@extends('layouts.app')
@section('title', 'حسابي')
@section('content')
<div class="card narrow">
    <h1>حسابي</h1>
    <p class="muted">{{ auth()->user()->name }} - {{ auth()->user()->email }} - {{ auth()->user()->roleName() }}</p>
    <form method="POST" action="{{ route('profile.update') }}">
        @csrf @method('PUT')
        <div class="field"><label>الهاتف</label><input name="phone" value="{{ old('phone', auth()->user()->phone) }}"></div>
        <div class="field"><label>كلمة المرور الحالية</label><input type="password" name="current_password" autocomplete="current-password"></div>
        <div class="field"><label>كلمة المرور الجديدة</label><input type="password" name="password" autocomplete="new-password"></div>
        <div class="field"><label>تأكيد كلمة المرور الجديدة</label><input type="password" name="password_confirmation" autocomplete="new-password"></div>
        <button class="btn">حفظ</button>
    </form>
</div>
@endsection
