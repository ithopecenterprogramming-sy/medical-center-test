@extends('layouts.app')
@section('title', '403')
@section('content')
<div class="card narrow"><h1>403</h1><p>ليس لديك صلاحية للوصول إلى هذه الصفحة.</p><a href="{{ url('/') }}">العودة للرئيسية</a></div>
@endsection
