@extends('layouts.app')
@section('title', 'معايير النتيجة')
@section('content')
<div class="bar"><h1>معايير {{ $test->name }}</h1><a class="btn gray" href="{{ route('tests.index') }}">رجوع</a></div>
<div class="card">
    <form class="inline-form" method="POST" action="{{ route('parameters.store', $test) }}">
        @csrf
        <input name="name" placeholder="اسم المعيار" required style="flex:1">
        <input name="unit" placeholder="الوحدة" style="width:120px">
        <input type="number" step="0.001" name="min_value" placeholder="الحد الأدنى" style="width:140px">
        <input type="number" step="0.001" name="max_value" placeholder="الحد الأعلى" style="width:140px">
        <button class="btn">إضافة</button>
    </form>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>المعيار</th><th>الوحدة</th><th>الأدنى</th><th>الأعلى</th><th></th></tr></thead>
        <tbody>
        @forelse ($test->parameters as $p)
            <tr><td>{{ $p->name }}</td><td>{{ $p->unit }}</td><td>{{ $p->min_value !== null ? (float) $p->min_value : '-' }}</td><td>{{ $p->max_value !== null ? (float) $p->max_value : '-' }}</td>
                <td>@include('partials.delete', ['action' => route('parameters.destroy', $p)])</td></tr>
        @empty <tr><td colspan="5" class="muted">لا توجد معايير: ستكون النتيجة نصية.</td></tr> @endforelse
        </tbody>
    </table>
</div>
@endsection
