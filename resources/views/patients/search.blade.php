@extends('layouts.app')
@section('title', 'بحث')
@section('content')
<h1>نتائج البحث: {{ $q }}</h1>
<div class="card">
    @forelse ($patients as $p)
        <div class="list-row"><span><b>{{ $p->name }}</b> <small class="muted">{{ $p->phone }}</small></span><a class="btn sm" href="{{ route('patients.show', $p) }}">الملف</a></div>
    @empty <p class="muted">لا توجد نتائج.</p> @endforelse
</div>
@endsection
