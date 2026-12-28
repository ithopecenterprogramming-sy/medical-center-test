@extends('layouts.app')
@section('title', '404')
@section('content')
<div class="card narrow"><h1>404</h1><p>الصفحة غير موجودة.</p><a href="{{ url('/') }}">العودة للرئيسية</a></div>
@endsection
