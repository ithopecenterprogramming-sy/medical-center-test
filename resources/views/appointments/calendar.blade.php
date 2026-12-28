@extends('layouts.app')
@section('title', 'التقويم الأسبوعي')
@section('content')
<div class="bar">
    <h1>التقويم الأسبوعي</h1>
    <form class="filters">
        <input type="hidden" name="week" value="{{ $start->format('Y-m-d') }}">
        <select name="doctor_id" onchange="this.form.submit()"><option value="">كل الأطباء</option>
            @foreach ($doctors as $d)<option value="{{ $d->id }}" @selected(request('doctor_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
    </form>
    <div class="actions">
        <a class="btn sm gray" href="{{ route('appointments.calendar', ['week' => $start->copy()->subWeek()->format('Y-m-d'), 'doctor_id' => request('doctor_id')]) }}">الأسبوع السابق</a>
        <a class="btn sm gray" href="{{ route('appointments.calendar', ['week' => $start->copy()->addWeek()->format('Y-m-d'), 'doctor_id' => request('doctor_id')]) }}">الأسبوع التالي</a>
        <a class="btn sm" href="{{ route('appointments.create') }}">حجز موعد</a>
    </div>
</div>
<div class="week">
    @for ($i = 0; $i < 7; $i++)
        @php $day = $start->copy()->addDays($i); @endphp
        <div @class(['day', 'today' => $day->isToday()])>
            <h3>{{ \App\Models\DoctorSchedule::DAYS[$day->dayOfWeek] }}<small>{{ $day->format('m-d') }}</small></h3>
            @forelse ($days->get($day->format('Y-m-d'), []) as $a)
                <div class="appt {{ $a->status }}"><b>{{ $a->hhmm() }}</b> {{ $a->patient->name }}<small>{{ $a->doctor->name }}</small></div>
            @empty <p class="muted">-</p> @endforelse
        </div>
    @endfor
</div>
@endsection
