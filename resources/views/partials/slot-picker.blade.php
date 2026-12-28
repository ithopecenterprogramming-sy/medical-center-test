<form method="GET" action="{{ $action }}">
    @foreach ($keep ?? [] as $key => $value) <input type="hidden" name="{{ $key }}" value="{{ $value }}"> @endforeach
    <div class="field">
        <label>الطبيب</label>
        <select name="doctor_id" required onchange="this.form.submit()">
            <option value="">— اختر الطبيب —</option>
            @foreach ($doctors as $doctor)
                <option value="{{ $doctor->id }}" @selected($doctorId === $doctor->id)>
                    {{ $doctor->name }} - {{ $doctor->specialties->pluck('name')->join('، ') }}
                </option>
            @endforeach
        </select>
    </div>
    @if ($selected = $doctors->firstWhere('id', $doctorId))
        <div class="field muted">
            دوام الطبيب:
            @forelse ($selected->schedules->sortBy(fn ($s) => [($s->day_of_week + 1) % 7, $s->start_time]) as $s)
                <div>{{ \App\Models\DoctorSchedule::DAYS[$s->day_of_week] }} {{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }} ({{ $s->clinic->name }})</div>
            @empty
                لا يوجد دوام محدد.
            @endforelse
        </div>
    @endif
    <div class="field">
        <label>التاريخ</label>
        <input type="date" name="date" value="{{ $date }}" min="{{ today()->format('Y-m-d') }}"
               max="{{ today()->addDays(\App\Support\Slots::MAX_DAYS)->format('Y-m-d') }}" onchange="this.form.submit()" required>
    </div>
    @isset($visitType)
        <div class="field">
            <label>نوع الزيارة</label>
            <select name="visit_type" onchange="this.form.submit()">
                @foreach (\App\Models\Appointment::VISIT_TYPES as $key => $label)<option value="{{ $key }}" @selected($visitType === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
    @endisset
    <button class="btn gray">عرض المواعيد المتاحة</button>
</form>
