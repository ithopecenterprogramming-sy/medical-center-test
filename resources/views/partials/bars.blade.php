@php $max = max(1, collect($data)->max() ?? 0); @endphp
<div class="bars">
    @forelse ($data as $label => $value)
        <div class="bar-row">
            <span>{{ $label }}</span>
            <div class="track"><i style="width: {{ round($value / $max * 100, 1) }}%"></i></div>
            <b>{{ rtrim(rtrim(number_format($value, 2), '0'), '.') }}</b>
        </div>
    @empty
        <p class="muted">لا توجد بيانات.</p>
    @endforelse
</div>
