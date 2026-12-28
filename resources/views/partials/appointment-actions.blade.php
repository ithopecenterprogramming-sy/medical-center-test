@if (auth()->user()->hasRole('admin', 'receptionist'))
    @if ($a->status === 'pending')
        @include('partials.post', ['action' => route('appointments.confirm', $a), 'label' => 'تأكيد', 'class' => 'green'])
    @endif
    @if ($a->status === 'booked' && $a->date->copy()->setTimeFromTimeString($a->time)->isPast())
        @include('partials.post', ['action' => route('risk.noShow', $a), 'label' => 'لم يحضر', 'class' => 'gray', 'confirm' => 'تسجيل غياب المريض؟'])
    @endif
    @if (in_array($a->status, ['booked', 'no_show']) && $a->date->isToday())
        @include('partials.post', ['action' => route('appointments.arrive', $a), 'label' => 'وصل المريض', 'class' => 'green'])
    @endif
    @if (in_array($a->status, ['waiting', 'with_doctor', 'completed']))
        @include('partials.post', ['action' => route('invoices.fromVisit', $a), 'label' => 'الفاتورة', 'class' => 'gray'])
    @endif
    @if (in_array($a->status, ['pending', 'booked']))
        <a class="btn sm" href="{{ route('appointments.edit', $a) }}">تعديل</a>
    @endif
    @if (in_array($a->status, ['pending', 'booked', 'waiting']))
        @include('partials.post', ['action' => route('appointments.cancel', $a), 'label' => 'إلغاء', 'class' => 'gray', 'confirm' => 'إلغاء هذا الموعد؟'])
    @endif
@endif
