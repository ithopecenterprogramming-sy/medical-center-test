@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="bar">
    <h1>{{ $title }}</h1>
    <form class="filters">
        <input name="q" value="{{ request('q') }}" placeholder="بحث...">
        <button class="btn gray">بحث</button>
    </form>
    <a class="btn" href="{{ route("$route.create") }}">إضافة</a>
</div>
<div class="table-wrap">
    <table>
        <thead><tr>@foreach ($columns as $label => $value)<th>{{ $label }}</th>@endforeach<th></th></tr></thead>
        <tbody>
        @forelse ($items as $item)
            <tr>
                @foreach ($columns as $value)<td>{{ $value($item) }}</td>@endforeach
                <td>
                    <div class="actions">
                        @foreach ($links as $label => $url)<a class="btn sm green" href="{{ $url($item) }}">{{ $label }}</a>@endforeach
                        <a class="btn sm" href="{{ route("$route.edit", $item->id) }}">تعديل</a>
                        @include('partials.delete', ['action' => route("$route.destroy", $item->id)])
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ count($columns) + 1 }}" class="muted">لا توجد بيانات.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $items->links('partials.pagination') }}
@endsection
