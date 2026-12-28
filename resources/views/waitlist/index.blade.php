@extends('layouts.app')
@section('title', 'قائمة الانتظار')
@section('content')
<h1>قائمة الانتظار للمواعيد</h1>
<div class="card">
    <form class="inline-form" method="POST" action="{{ route('waitlist.store') }}">
        @csrf
        <select name="patient_id" required style="width:auto"><option value="">— المريض —</option>
            @foreach ($patients as $p)<option value="{{ $p->id }}">{{ $p->name }} - {{ $p->phone }}</option>@endforeach</select>
        <select name="doctor_id" required style="width:auto"><option value="">— الطبيب —</option>
            @foreach ($doctors as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
        <label style="margin:0">من</label><input type="date" name="from_date" value="{{ today()->format('Y-m-d') }}" required style="width:auto">
        <label style="margin:0">إلى</label><input type="date" name="to_date" value="{{ today()->addWeek()->format('Y-m-d') }}" required style="width:auto">
        <input name="notes" placeholder="ملاحظات" style="flex:1">
        <button class="btn">إضافة</button>
    </form>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>المريض</th><th>الهاتف</th><th>الطبيب</th><th>من</th><th>إلى</th><th>ملاحظات</th><th></th></tr></thead>
        <tbody>
        @forelse ($entries as $e)
            <tr><td>{{ $e->patient->name }}</td><td dir="ltr">{{ $e->patient->phone }}</td><td>{{ $e->doctor->name }}</td>
                <td>{{ $e->from_date->format('Y-m-d') }}</td><td>{{ $e->to_date->format('Y-m-d') }}</td><td>{{ $e->notes }}</td>
                <td><div class="actions"><a class="btn sm green" href="{{ route('appointments.create', ['patient_id' => $e->patient_id, 'doctor_id' => $e->doctor_id]) }}">حجز</a>@include('partials.delete', ['action' => route('waitlist.destroy', $e)])</div></td></tr>
        @empty <tr><td colspan="7" class="muted">القائمة فارغة.</td></tr> @endforelse
        </tbody>
    </table>
</div>
{{ $entries->links('partials.pagination') }}
@endsection
