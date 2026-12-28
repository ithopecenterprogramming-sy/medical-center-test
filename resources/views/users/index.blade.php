@extends('layouts.app')
@section('title', 'المستخدمون')
@section('content')
<div class="bar">
    <h1>المستخدمون</h1>
    <form class="filters">
        <select name="role" onchange="this.form.submit()">
            <option value="">كل الأدوار</option>
            @foreach (\App\Models\User::ROLES as $key => $label)
                <option value="{{ $key }}" @selected(request('role') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
    <a class="btn" href="{{ route('users.create') }}">إضافة مستخدم</a>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>الاسم</th><th>البريد</th><th>الدور</th><th>الاختصاصات</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->roleName() }}</td>
                <td>{{ $user->specialties->pluck('name')->join('، ') }}</td>
                <td><span class="badge {{ $user->is_active ? 'completed' : 'cancelled' }}">{{ $user->is_active ? 'فعال' : 'موقوف' }}</span></td>
                <td>
                    <div class="actions">
                        <a class="btn sm" href="{{ route('users.edit', $user) }}">تعديل</a>
                        @include('partials.delete', ['action' => route('users.destroy', $user)])
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
{{ $users->links('partials.pagination') }}
@endsection
