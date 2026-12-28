<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="15">
    <title>صالة الانتظار</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="tv">
    <h1>{{ \App\Models\Setting::get('center_name') }} - صالة الانتظار</h1>
    <h2>يرجى التوجه للعيادة</h2>
    <div class="tickets now">
        @forelse ($current as $a)<div><b>{{ $a->queue_number }}</b><span>{{ $a->clinic->name }}</span></div>
        @empty <p>-</p> @endforelse
    </div>
    <h2>في الانتظار</h2>
    <div class="tickets">
        @forelse ($waiting as $a)<div><b>{{ $a->queue_number }}</b><span>{{ $a->clinic->name }}</span></div>
        @empty <p>-</p> @endforelse
    </div>
</body>
</html>
