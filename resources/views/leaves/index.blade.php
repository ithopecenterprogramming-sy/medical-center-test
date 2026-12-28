@extends('layouts.app')
@section('title', 'إجازات الأطباء')
@section('content')
<h1>إجازات الأطباء</h1>
<div class="card">
    <form class="inline-form" method="POST" action="{{ route('leaves.store') }}">
        @csrf
        <select name="doctor_id" required style="width:auto">
            <option value="">— الطبيب —</option>
            @foreach ($doctors as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
        </select>
        <label style="margin:0">من</label><input type="date" name="from_date" required style="width:auto">
        <label style="margin:0">إلى</label><input type="date" name="to_date" required style="width:auto">
        <input name="reason" placeholder="السبب" style="flex:1">
        <button class="btn">إضافة</button>
    </form>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>الطبيب</th><th>من</th><th>إلى</th><th>السبب</th><th></th></tr></thead>
        <tbody>
        @forelse ($leaves as $leave)
            <tr><td>{{ $leave->doctor->name }}</td><td>{{ $leave->from_date->format('Y-m-d') }}</td><td>{{ $leave->to_date->format('Y-m-d') }}</td><td>{{ $leave->reason }}</td>
                <td>@include('partials.delete', ['action' => route('leaves.destroy', $leave)])</td></tr>
        @empty <tr><td colspan="5" class="muted">لا توجد إجازات.</td></tr> @endforelse
        </tbody>
    </table>
</div>
{{ $leaves->links('partials.pagination') }}
@endsection
