@php $max = max(1, $data->max() ?? 0); @endphp
<div class="columns">
    @foreach ($data as $label => $value)
        <div>
            <b>{{ number_format($value) }}</b>
            <div class="col" style="flex:0 0 {{ round($value / $max * 130) + 1 }}px"><i style="height:100%"></i></div>
            <span>{{ $label }}</span>
        </div>
    @endforeach
</div>
