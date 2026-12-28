@extends('layouts.app')
@section('title', 'تفسير التنبؤ')
@section('content')
<div class="bar">
    <h1>{{ $a->patient->name }} <small class="muted">{{ $a->date->format('Y-m-d') }} {{ $a->hhmm() }} - {{ $a->doctor->name }}</small></h1>
    <div class="actions">@include('partials.status', ['appointment' => $a]) <a class="btn sm gray" href="{{ route('risk.index', ['date' => $a->date->format('Y-m-d')]) }}">رجوع</a></div>
</div>
<div class="grid" style="margin-bottom:18px">
    <div class="stat t1"><span>احتمال عدم الحضور<b>{{ round($p * 100) }}%</b></span></div>
    <div class="stat t0"><span>احتمال الحضور<b>{{ 100 - round($p * 100) }}%</b></span></div>
    <div class="stat t2"><span>درجة الخطورة<b>{{ \App\Support\Ai\Advisor::LEVELS[$level] }}</b></span></div>
</div>
<div class="cols">
    <div class="card">
        <h2>لماذا ترتفع الخطورة؟</h2>
        @forelse ($explain['up'] as $f)
            <div class="list-row"><span>▲ {{ $f['text'] }}<small class="muted"> - {{ $f['label'] }}</small></span><b dir="ltr">+{{ number_format($f['value'], 2) }}</b></div>
        @empty <p class="muted">لا توجد عوامل مؤثرة ترفع الخطورة.</p> @endforelse
    </div>
    <div class="card">
        <h2>ما الذي يخفضها؟</h2>
        @forelse ($explain['down'] as $f)
            <div class="list-row"><span>▼ {{ $f['text'] }}<small class="muted"> - {{ $f['label'] }}</small></span><b dir="ltr">{{ number_format($f['value'], 2) }}</b></div>
        @empty <p class="muted">لا توجد عوامل مؤثرة تخفض الخطورة.</p> @endforelse
    </div>
</div>
<p class="muted">الرقم هو أثر العامل مقارنة بموعد متوسط: كلما ابتعد عن الصفر كان تأثيره أكبر. العوامل ارتباطات إحصائية وليست أسباباً مؤكدة.</p>

@if ($upcoming)
    <div class="card">
        <h2>قرار الجدولة وسببه</h2>
        @foreach ($decisions as [$label, $reason])
            <div class="list-row"><span><b>{{ $label }}</b><small class="muted"> - {{ $reason }}</small></span></div>
        @endforeach
        <div class="actions" style="margin-top:12px">
            @include('partials.post', ['action' => route('risk.remind', $a), 'label' => 'تم إرسال تذكير', 'class' => 'gray'])
            @if (! $a->confirmed_at) @include('partials.post', ['action' => route('risk.confirmed', $a), 'label' => 'المريض أكد الحضور', 'class' => 'green']) @endif
            <a class="btn sm" href="{{ route('appointments.edit', $a) }}">تغيير الموعد</a>
        </div>
        <p class="muted">نص التذكير: مرحباً {{ $a->patient->name }}، نذكرك بموعدك يوم {{ $a->date->format('Y-m-d') }} الساعة {{ $a->hhmm() }} لدى {{ $a->doctor->name }}.@if ($a->tracking_code) للتأكيد أو الإلغاء: {{ route('booking.track') }} (الرمز {{ $a->tracking_code }})@endif</p>
    </div>
    <div class="card">
        <h2>الاتصال الهاتفي <a href="tel:{{ $a->patient->phone }}" dir="ltr">{{ $a->patient->phone }}</a></h2>
        @if ($a->called_at)<p class="muted">آخر اتصال {{ $a->called_at->format('m-d H:i') }}: {{ $a->call_note }}</p>@endif
        <form class="inline-form" method="POST" action="{{ route('risk.call', $a) }}">
            @csrf
            <select name="result" style="width:auto"><option value="confirmed">أكد الحضور</option><option value="no_answer">لم يرد</option><option value="cancel">طلب الإلغاء</option></select>
            <input name="note" placeholder="ملاحظة" style="flex:1">
            <button class="btn">تسجيل النتيجة</button>
        </form>
    </div>
    @if ($alternatives)
        <div class="card">
            <h2>أوقات بديلة أكثر ملاءمة</h2>
            @foreach ($alternatives as $alt)
                <div class="list-row">
                    <span><b>{{ $alt['date'] }} {{ $alt['time'] }}</b> - احتمال الغياب {{ round($alt['p'] * 100) }}% بدلاً من {{ round($p * 100) }}%<small class="muted"> - {{ $alt['why'] }}</small></span>
                    <a class="btn sm gray" href="{{ route('appointments.edit', ['appointment' => $a, 'doctor_id' => $a->doctor_id, 'date' => $alt['date']]) }}">نقل الموعد</a>
                </div>
            @endforeach
        </div>
    @endif
    @if (isset($decisions['waitlist']) || isset($decisions['overbook']))
        <div class="card">
            <h2>قائمة الانتظار</h2>
            @forelse ($waiting as $entry)
                <div class="list-row"><span>{{ $entry->patient->name }} <small class="muted" dir="ltr">{{ $entry->patient->phone }}</small></span></div>
            @empty <p class="muted">لا يوجد منتظرون. <a href="{{ route('waitlist.index') }}">إضافة</a></p> @endforelse
            @if (isset($decisions['overbook']))
                <h2 style="margin-top:16px">حجز مزدوج في نفس الوقت</h2>
                <form class="inline-form" method="POST" action="{{ route('risk.overbook', $a) }}" data-confirm="حجز مريض ثانٍ في نفس الوقت؟">
                    @csrf
                    <select name="patient_id" required style="flex:1">
                        <option value="">— اختر المريض —</option>
                        @if ($waiting->isNotEmpty())
                            <optgroup label="من قائمة الانتظار">@foreach ($waiting as $entry)<option value="{{ $entry->patient_id }}">{{ $entry->patient->name }}</option>@endforeach</optgroup>
                        @endif
                        <optgroup label="كل المرضى">@foreach ($patients as $patient)<option value="{{ $patient->id }}">{{ $patient->name }} - {{ $patient->phone }}</option>@endforeach</optgroup>
                    </select>
                    <button class="btn">حجز</button>
                </form>
            @endif
        </div>
    @endif
@elseif ($a->status === 'booked')
    @include('partials.post', ['action' => route('risk.noShow', $a), 'label' => 'تسجيل غياب', 'class' => 'red'])
@endif
@endsection
