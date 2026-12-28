@extends('layouts.app')
@section('title', 'مستخدم')
@section('content')
<div class="card narrow">
    <h1>{{ $user->exists ? 'تعديل مستخدم' : 'إضافة مستخدم' }}</h1>
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="field"><label>الاسم</label><input name="name" value="{{ old('name', $user->name) }}" required></div>
        <div class="field"><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
        <div class="field"><label>كلمة المرور @if ($user->exists)<span class="muted">(اتركها فارغة لعدم التغيير)</span>@endif</label><input type="password" name="password" autocomplete="new-password"></div>
        <div class="field"><label>الهاتف</label><input name="phone" value="{{ old('phone', $user->phone) }}"></div>
        <div class="field">
            <label>الدور</label>
            <select name="role" id="role" required>
                @foreach (\App\Models\User::ROLES as $key => $label)
                    <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field doctor-only"><label>أجرة الكشفية</label><input type="number" step="0.01" min="0" name="consultation_fee" value="{{ old('consultation_fee', $user->consultation_fee ?? 0) }}"></div>
        <div class="field doctor-only" id="specialties">
            <label>الاختصاصات</label>
            @php $selected = old('specialties', $user->specialties->pluck('id')->all()); @endphp
            <div class="slots">
                @foreach ($specialties as $specialty)
                    <label><input type="checkbox" name="specialties[]" value="{{ $specialty->id }}" @checked(in_array($specialty->id, $selected))> {{ $specialty->name }}</label>
                @endforeach
            </div>
        </div>
        <div class="field"><label><input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $user->is_active)> الحساب فعال</label></div>
        <button class="btn">حفظ</button>
        <a class="btn gray" href="{{ route('users.index') }}">رجوع</a>
    </form>
</div>
<script>
    const role = document.getElementById('role');
    const toggle = () => document.querySelectorAll('.doctor-only').forEach(el => el.hidden = role.value !== 'doctor');
    role.addEventListener('change', toggle);
    toggle();
</script>
@endsection
