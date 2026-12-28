@extends('layouts.app')
@section('title', 'سجل العمليات')
@section('content')
<div class="bar">
    <h1>سجل العمليات</h1>
    <form class="filters">
        <select name="user_id" onchange="this.form.submit()"><option value="">كل المستخدمين</option>
            @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select>
        <select name="subject" onchange="this.form.submit()"><option value="">كل السجلات</option>
            @foreach ($subjects as $key => $label)<option value="{{ $key }}" @selected(request('subject') === $key)>{{ $label }}</option>@endforeach</select>
    </form>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>الوقت</th><th>المستخدم</th><th>العملية</th><th>السجل</th><th>الحقول المعدلة</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr><td dir="ltr">{{ $log->created_at->format('Y-m-d H:i') }}</td><td>{{ $log->user?->name ?? '-' }}</td>
                <td>{{ \App\Models\ActivityLog::ACTIONS[$log->action] }}</td><td>{{ $subjects[$log->subject] ?? $log->subject }} #{{ $log->subject_id }}</td>
                <td dir="ltr">{{ $log->details }}</td><td dir="ltr">{{ $log->ip }}</td></tr>
        @empty <tr><td colspan="6" class="muted">لا توجد عمليات.</td></tr> @endforelse
        </tbody>
    </table>
</div>
{{ $logs->links('partials.pagination') }}
@endsection
