@extends('layouts.app')
@section('title', 'الدوام الأسبوعي')
@section('content')
<div class="bar">
    <h1>الدوام الأسبوعي للأطباء</h1>
    @if (auth()->user()->role !== 'doctor')
        <form class="filters">
            <select name="doctor_id" onchange="this.form.submit()">
                <option value="">كل الأطباء</option>
                @foreach ($doctors as $doctor)
                    <option value="{{ $doctor->id }}" @selected(request('doctor_id') == $doctor->id)>{{ $doctor->name }}</option>
                @endforeach
            </select>
        </form>
    @endif
    @if (auth()->user()->role === 'admin') <a class="btn" href="{{ route('schedules.create') }}">إضافة دوام</a> @endif
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>الطبيب</th><th>اليوم</th><th>من</th><th>إلى</th><th>مدة الموعد</th><th>العيادة</th><th></th></tr></thead>
        <tbody>
        @forelse ($schedules as $s)
            <tr>
                <td>{{ $s->doctor->name }}</td>
                <td>{{ \App\Models\DoctorSchedule::DAYS[$s->day_of_week] }}</td>
                <td>{{ substr($s->start_time, 0, 5) }}</td>
                <td>{{ substr($s->end_time, 0, 5) }}</td>
                <td>{{ $s->slot_minutes }} دقيقة</td>
                <td>{{ $s->clinic->name }}</td>
                <td>
                    @if (auth()->user()->role === 'admin')
                        <div class="actions">
                            <a class="btn sm" href="{{ route('schedules.edit', $s) }}">تعديل</a>
                            @include('partials.delete', ['action' => route('schedules.destroy', $s)])
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">لا يوجد دوام.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $schedules->links('partials.pagination') }}
@endsection
