@extends('layouts.app')
@section('title', 'الزيارة')
@section('content')
@php $p = $appointment->patient; @endphp
<div class="bar">
    <h1>{{ $p->name }}</h1>
    <div class="actions no-print">
        @include('partials.status')
        <a class="btn sm gray" href="{{ route('patients.show', $p) }}">ملف المريض</a>
        <a class="btn sm gray" href="{{ route('visits.prescription', $appointment) }}" target="_blank">طباعة الوصفة</a>
        <a class="btn sm gray" href="{{ route('queue') }}">رجوع</a>
    </div>
</div>

@if ($p->allergies)<div class="alert err">⚠️ حساسية: {{ $p->allergies }}</div>@endif
@if ($p->chronic_diseases)<div class="alert ok">أمراض مزمنة: {{ $p->chronic_diseases }}</div>@endif
<div class="card">
    <div class="grid info">
        <div>الهاتف: {{ $p->phone }}</div>
        <div>الجنس: {{ \App\Models\Patient::GENDERS[$p->gender] ?? '-' }}</div>
        <div>العمر: {{ $p->birth_date ? (int) $p->birth_date->diffInYears(today()).' سنة' : '-' }}</div>
        <div>الطبيب: {{ $appointment->doctor->name }}</div>
        <div>الموعد: {{ $appointment->date->format('Y-m-d') }} {{ $appointment->hhmm() }}</div>
        <div>ضغط الدم: <span dir="ltr">{{ $appointment->blood_pressure ?? '-' }}</span></div>
        <div>الحرارة: {{ $appointment->temperature ?? '-' }}</div>
        <div>النبض: {{ $appointment->pulse ?? '-' }}</div>
        <div>الوزن: {{ $appointment->weight ?? '-' }}</div>
    </div>
    @if ($appointment->notes)<p>ملاحظات الحجز: {{ $appointment->notes }}</p>@endif
</div>

<div class="card">
    <h2>التشخيص</h2>
    @if ($editable)
        <form method="POST" action="{{ route('visits.diagnose', $appointment) }}">
            @csrf
            @method('PUT')
            <div class="field"><textarea name="diagnosis" required placeholder="التشخيص">{{ old('diagnosis', $appointment->diagnosis) }}</textarea></div>
            <div class="field"><textarea name="doctor_notes" placeholder="ملاحظات الطبيب">{{ old('doctor_notes', $appointment->doctor_notes) }}</textarea></div>
            <button class="btn">حفظ التشخيص</button>
        </form>
    @else
        <p class="pre">{{ $appointment->diagnosis ?? '-' }}</p>
        <p class="pre muted">{{ $appointment->doctor_notes }}</p>
    @endif
</div>

<div class="card">
    <h2>الوصفة الطبية</h2>
    @php $columns = ['medicine' => 'الدواء', 'quantity' => 'الكمية', 'dosage' => 'الجرعة', 'frequency' => 'التكرار', 'duration' => 'المدة', 'instructions' => 'تعليمات']; @endphp
    <div class="table-wrap">
        <table>
            <thead><tr>@foreach ($columns as $label)<th>{{ $label }}</th>@endforeach<th class="no-print"></th></tr></thead>
            <tbody>
            @forelse ($appointment->prescriptions as $rx)
                <tr>
                    @foreach ($columns as $field => $label)
                        <td>
                            @if ($editable && ! $rx->dispensed_at)
                                <input form="rx{{ $rx->id }}" name="{{ $field }}" value="{{ $rx->$field }}" @required($field === 'medicine') @readonly($field === 'medicine' && $rx->medicine_id)>
                                @if ($field === 'medicine')<input form="rx{{ $rx->id }}" type="hidden" name="medicine_id" value="{{ $rx->medicine_id }}">@endif
                            @else
                                {{ $rx->$field }}
                            @endif
                        </td>
                    @endforeach
                    <td class="no-print">
                        @if ($rx->dispensed_at)<span class="badge completed">تم الصرف</span>@endif
                        @if ($editable && ! $rx->dispensed_at)
                            <div class="actions">
                                <form id="rx{{ $rx->id }}" method="POST" action="{{ route('prescriptions.update', $rx) }}">@csrf @method('PUT')<button class="btn sm">تعديل</button></form>
                                @include('partials.delete', ['action' => route('prescriptions.destroy', $rx)])
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">لا توجد أدوية.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($editable)
        <form class="inline-form no-print" method="POST" action="{{ route('prescriptions.store', $appointment) }}">
            @csrf
            <div class="grid" style="flex:1">
                <select name="medicine_id">
                    <option value="">من خارج الصيدلية (اكتب الاسم)</option>
                    @foreach ($medicines as $m)<option value="{{ $m->id }}">{{ $m->name }} (المتوفر {{ (int) $m->stock }})</option>@endforeach
                </select>
                @foreach ($columns as $field => $label)
                    <input name="{{ $field }}" placeholder="{{ $label }}" @if ($field === 'quantity') type="number" min="1" @endif>
                @endforeach
            </div>
            <button class="btn">إضافة دواء</button>
        </form>
    @endif
</div>

<div class="card">
    <h2>التحاليل وصور الأشعة</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الطلب</th><th>النوع</th><th>الحالة</th><th>النتيجة</th><th class="no-print"></th></tr></thead>
            <tbody>
            @forelse ($appointment->orders as $order)
                <tr>
                    <td>{{ $order->test->name }}<div class="muted">{{ $order->notes }}</div></td>
                    <td>{{ \App\Models\Test::TYPES[$order->test->type] }}</td>
                    <td><span class="badge {{ $order->status }}">{{ \App\Models\TestOrder::STATUSES[$order->status] }}</span></td>
                    <td class="pre">@foreach ($order->results as $r)<div>{{ $r->name }}: <b>{{ (float) $r->value }}</b> {{ $r->unit }} @if ($r->flag())<span class="badge cancelled">{{ $r->flag() === 'high' ? 'مرتفع' : 'منخفض' }}</span>@endif</div>@endforeach{{ $order->result }}@if ($order->status === 'completed')<div><a href="{{ route('orders.print', $order) }}" target="_blank">طباعة التقرير</a></div>@endif
                        @if ($order->result_file)<div><a href="{{ route('orders.file', $order) }}" target="_blank">عرض المرفق</a></div>@endif</td>
                    <td class="no-print">
                        @if ($editable && $order->status === 'pending')
                            @include('partials.delete', ['action' => route('orders.destroy', $order)])
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">لا توجد طلبات.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($editable)
        <form class="inline-form no-print" method="POST" action="{{ route('orders.store', $appointment) }}">
            @csrf
            <select name="test_id" required style="width:auto">
                <option value="">— اختر التحليل أو الصورة —</option>
                @foreach ($tests as $type => $group)
                    <optgroup label="{{ \App\Models\Test::TYPES[$type] }}">
                        @foreach ($group as $test)<option value="{{ $test->id }}">{{ $test->name }}</option>@endforeach
                    </optgroup>
                @endforeach
            </select>
            <input name="notes" placeholder="ملاحظات للفني" style="flex:1">
            <button class="btn">إرسال الطلب</button>
        </form>
    @endif
</div>

<div class="card no-print">
    <h2>التقارير الطبية والإجازات</h2>
    @forelse ($appointment->reports as $report)
        <div class="list-row">
            <a href="{{ route('reports.medical', $report) }}" target="_blank">{{ \App\Models\MedicalReport::TYPES[$report->type] }} - {{ $report->created_at->format('Y-m-d') }}</a>
            @if ($editable) @include('partials.delete', ['action' => route('reports.destroy', $report)]) @endif
        </div>
    @empty <p class="muted">لا توجد تقارير.</p> @endforelse
    @if ($editable)
        <form method="POST" action="{{ route('reports.store', $appointment) }}" style="margin-top:12px">
            @csrf
            <div class="inline-form field">
                <select name="type" style="width:auto">@foreach (\App\Models\MedicalReport::TYPES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
                <label style="margin:0">للإجازة: من</label><input type="date" name="from_date" style="width:auto">
                <input type="number" name="days" min="1" max="365" placeholder="عدد الأيام" style="width:120px">
            </div>
            <div class="field"><textarea name="content" placeholder="نص التقرير" required></textarea></div>
            <button class="btn">حفظ التقرير</button>
        </form>
    @endif
</div>

@if ($editable && $appointment->status === 'with_doctor')
    <div class="no-print">
        @include('partials.post', ['action' => route('visits.complete', $appointment), 'label' => 'إنهاء الزيارة', 'class' => 'green', 'confirm' => 'إنهاء الزيارة؟ (تأكد من حفظ التشخيص)'])
    </div>
@endif

@if ($history->isNotEmpty())
    <div class="card no-print" style="margin-top:16px">
        <h2>الزيارات السابقة</h2>
        @foreach ($history as $visit)
            <details>
                <summary>{{ $visit->date->format('Y-m-d') }} - {{ $visit->doctor->name }}</summary>
                <p class="pre">التشخيص: {{ $visit->diagnosis }}</p>
                <p>الأدوية: {{ $visit->prescriptions->pluck('medicine')->join('، ') ?: '-' }}</p>
                @foreach ($visit->orders as $order)
                    <p class="pre">{{ $order->test->name }}: {{ $order->summary() }}
                        @if ($order->result_file)<a href="{{ route('orders.file', $order) }}" target="_blank">(المرفق)</a>@endif</p>
                @endforeach
            </details>
        @endforeach
    </div>
@endif
@endsection
