@extends('layouts.app')
@section('title', $patient->name)
@section('content')
@php $user = auth()->user(); @endphp
<div class="bar">
    <h1>{{ $patient->name }}</h1>
    <div class="actions">
        @if ($user->hasRole('admin', 'receptionist'))
            <a class="btn sm green" href="{{ route('appointments.create', ['patient_id' => $patient->id]) }}">حجز موعد</a>
            <a class="btn sm gray" href="{{ route('patients.edit', $patient->id) }}">تعديل البيانات</a>
        @endif
        @if ($financial)
            <form method="POST" action="{{ route('invoices.store') }}">@csrf<input type="hidden" name="patient_id" value="{{ $patient->id }}"><button class="btn sm">فاتورة جديدة</button></form>
        @endif
    </div>
</div>
@if ($medical && $patient->allergies)<div class="alert err">⚠️ حساسية: {{ $patient->allergies }}</div>@endif
<div class="card">
    <div class="grid info">
        <div>الهاتف: {{ $patient->phone }}</div>
        <div>الجنس: {{ \App\Models\Patient::GENDERS[$patient->gender] ?? '-' }}</div>
        <div>العمر: {{ $patient->birth_date ? (int) $patient->birth_date->diffInYears(today()).' سنة' : '-' }}</div>
        <div>العنوان: {{ $patient->address ?? '-' }}</div>
        <div>التأمين: {{ $patient->insurer ? $patient->insurer->name.' ('.$patient->insurer->coverage_percent.'%)' : '-' }}</div>
        @if ($medical)
            <div>زمرة الدم: <span dir="ltr">{{ $patient->blood_type ?? '-' }}</span></div>
            <div>أمراض مزمنة: {{ $patient->chronic_diseases ?? '-' }}</div>
        @endif
    </div>
</div>
@if ($vitals->count() > 1)
    <div class="cols">
        @foreach (['weight' => 'تطور الوزن', 'pulse' => 'تطور النبض'] as $field => $title)
            <div class="card"><h2>{{ $title }}</h2>
                @include('partials.bars', ['data' => $vitals->filter->$field->mapWithKeys(fn ($a) => [$a->date->format('Y-m-d') => (float) $a->$field])])
            </div>
        @endforeach
    </div>
@endif
<div class="card">
    <h2>المواعيد والزيارات</h2>
    @forelse ($appointments as $a)
        <details @if ($loop->first) open @endif>
            <summary>{{ $a->date->format('Y-m-d') }} {{ $a->hhmm() }} - {{ $a->doctor->name }} - {{ $a->clinic->name }} @include('partials.status', ['appointment' => $a])</summary>
            @if ($medical)
                <p class="pre">التشخيص: {{ $a->diagnosis ?? '-' }}</p>
                <p>الأدوية: {{ $a->prescriptions->pluck('medicine')->join('، ') ?: '-' }}</p>
                @foreach ($a->orders as $order)
                    <p class="pre">{{ $order->test->name }}: {{ $order->summary() }}</p>
                @endforeach
            @endif
            <div class="actions" style="margin-top:8px">
                @if (in_array($a->status, ['with_doctor', 'completed']) && ($user->role === 'admin' || ($user->role === 'doctor' && $a->doctor_id === $user->id)))
                    <a class="btn sm" href="{{ route('visits.show', $a) }}">فتح الزيارة</a>
                @endif
                @if ($financial && in_array($a->status, ['waiting', 'with_doctor', 'completed']))
                    @include('partials.post', ['action' => route('invoices.fromVisit', $a), 'label' => 'فاتورة الزيارة', 'class' => 'green'])
                @endif
            </div>
        </details>
    @empty <p class="muted">لا توجد مواعيد.</p> @endforelse
</div>
<div class="cols">
    @if ($user->role !== 'accountant')
        <div class="card">
            <h2>المرفقات</h2>
            @forelse ($patient->files as $file)
                <div class="list-row">
                    <a href="{{ route('files.show', $file) }}" target="_blank">{{ $file->title }}</a>
                    @if ($user->role === 'admin') @include('partials.delete', ['action' => route('files.destroy', $file)]) @endif
                </div>
            @empty <p class="muted">لا توجد ملفات.</p> @endforelse
            <form class="inline-form" method="POST" action="{{ route('files.store', $patient) }}" enctype="multipart/form-data" style="margin-top:12px">
                @csrf
                <input name="title" placeholder="عنوان الملف" required>
                <input type="file" name="file" accept=".jpg,.jpeg,.png,.pdf" required>
                <button class="btn sm">رفع</button>
            </form>
        </div>
    @endif
    @if ($financial)
        <div class="card">
            <h2>الفواتير</h2>
            @forelse ($invoices as $invoice)
                <div class="list-row">
                    <a href="{{ route('invoices.show', $invoice) }}">#{{ $invoice->id }} - {{ $invoice->created_at->format('Y-m-d') }}</a>
                    <span>{{ number_format($invoice->total, 2) }} <span class="badge {{ $invoice->status }}">{{ \App\Models\Invoice::STATUSES[$invoice->status] }}</span></span>
                </div>
            @empty <p class="muted">لا توجد فواتير.</p> @endforelse
            @if ($invoices->isNotEmpty())<div class="list-row"><b>المتبقي على المريض</b><b>{{ number_format($invoices->sum->due(), 2) }}</b></div>@endif
        </div>
    @endif
</div>
@endsection
