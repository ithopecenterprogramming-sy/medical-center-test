@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="card narrow">
    <h1>{{ $item->exists ? 'تعديل' : 'إضافة' }} - {{ $title }}</h1>
    <form method="POST" action="{{ $item->exists ? route("$route.update", $item->id) : route("$route.store") }}">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        @foreach ($fields as $name => $field)
            @php
                [$label, $type] = $field;
                $value = old($name, $type === 'date' ? $item->$name?->format('Y-m-d') : $item->$name);
            @endphp
            <div class="field">
                <label for="{{ $name }}">{{ $label }}</label>
                @if ($type === 'textarea')
                    <textarea id="{{ $name }}" name="{{ $name }}">{{ $value }}</textarea>
                @elseif ($type === 'checkbox')
                    <input id="{{ $name }}" type="checkbox" name="{{ $name }}" value="1" @checked(old($name))>
                @elseif ($type === 'select')
                    <select id="{{ $name }}" name="{{ $name }}">
                        <option value="">— اختر —</option>
                        @foreach ($field[2] as $key => $text)
                            <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>
                        @endforeach
                    </select>
                @else
                    <input id="{{ $name }}" type="{{ $type }}" @if ($type === 'number') step="any" min="0" @endif name="{{ $name }}" value="{{ $value }}">
                @endif
            </div>
        @endforeach
        <button class="btn">حفظ</button>
        <a class="btn gray" href="{{ route("$route.index") }}">رجوع</a>
    </form>
</div>
@endsection
