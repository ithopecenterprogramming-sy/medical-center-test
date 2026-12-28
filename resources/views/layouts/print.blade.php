<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="sheet">
    <div class="no-print actions" style="margin-bottom:16px"><button class="btn" onclick="print()">طباعة</button></div>
    <div class="paper">
        <div class="letterhead">
            <img src="{{ asset('img/logo.svg') }}" alt="">
            <div class="grow"><h1>{{ \App\Models\Setting::get('center_name') }}</h1><div class="muted">{{ \App\Models\Setting::get('address') }} {{ \App\Models\Setting::get('phone') }}</div></div>
            <h2>@yield('title')</h2>
        </div>
        @yield('content')
    </div>
</body>
</html>
