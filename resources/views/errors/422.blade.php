@extends('layouts.app')
@section('title', 'تعذر تنفيذ العملية')
@section('content')
<div class="card narrow"><h1>تعذر تنفيذ العملية</h1><p>{{ $exception->getMessage() }}</p><a href="{{ url()->previous() }}">رجوع</a></div>
@endsection
