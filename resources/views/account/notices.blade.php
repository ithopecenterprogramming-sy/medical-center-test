@extends('layouts.app')
@section('title', 'الإشعارات')
@section('content')
<div class="bar">
    <h1>الإشعارات</h1>
    @include('partials.post', ['action' => route('notices.readAll'), 'label' => 'تعليم الكل كمقروء', 'class' => 'gray'])
</div>
<div class="card">
    @forelse ($notices as $notice)
        <form class="list-row" method="POST" action="{{ route('notices.open', $notice) }}">
            @csrf
            <span>@if (! $notice->read_at)<b>{{ $notice->title }}</b>@else{{ $notice->title }}@endif<small class="muted"> - {{ $notice->created_at->format('Y-m-d H:i') }}</small></span>
            <button class="btn sm gray">فتح</button>
        </form>
    @empty
        <p class="muted">لا توجد إشعارات.</p>
    @endforelse
</div>
{{ $notices->links('partials.pagination') }}
@endsection
