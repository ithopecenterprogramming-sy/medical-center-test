@extends('layouts.app')
@section('title', 'الصيدلية')
@section('content')
<div class="bar"><h1>الصيدلية</h1><a class="btn" href="{{ route('medicines.index') }}">الأدوية والمخزون</a></div>
@forelse ($pending as $items)
    @php $visit = $items->first()->appointment; @endphp
    <div class="card">
        <h2>{{ $visit->patient->name }} <small class="muted">- {{ $visit->doctor->name }} - {{ $visit->date->format('Y-m-d') }}</small></h2>
        @if ($visit->patient->allergies)<div class="alert err">حساسية: {{ $visit->patient->allergies }}</div>@endif
        @foreach ($items as $rx)
            <form class="list-row" method="POST" action="{{ route('pharmacy.dispense', $rx) }}">
                @csrf
                <span><b>{{ $rx->medicine }}</b> × {{ $rx->quantity }} {{ $rx->drug->unit }}
                    <small class="muted">{{ collect([$rx->dosage, $rx->frequency, $rx->duration, $rx->instructions])->filter()->join(' - ') }} (المتوفر: {{ $rx->drug->usableStock() }})</small></span>
                <button class="btn sm green">صرف</button>
            </form>
        @endforeach
    </div>
@empty
    <div class="card muted">لا توجد وصفات بانتظار الصرف.</div>
@endforelse
<div class="cols">
    <div class="card">
        <h2>مخزون منخفض</h2>
        @forelse ($low as $m)
            <div class="list-row"><a href="{{ route('medicines.stock', $m) }}">{{ $m->name }}</a><span class="badge cancelled">{{ (int) $m->stock }}</span></div>
        @empty <p class="muted">لا يوجد.</p> @endforelse
    </div>
    <div class="card">
        <h2>تنتهي خلال 90 يوماً</h2>
        @forelse ($expiring as $b)
            <div class="list-row"><a href="{{ route('medicines.stock', $b->medicine) }}">{{ $b->medicine->name }} ({{ $b->quantity }})</a>
                <span class="badge {{ $b->expiry_date->lt(today()) ? 'cancelled' : 'pending' }}">{{ $b->expiry_date->format('Y-m-d') }}</span></div>
        @empty <p class="muted">لا يوجد.</p> @endforelse
    </div>
</div>
@endsection
