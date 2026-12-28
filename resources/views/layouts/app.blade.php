<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - المركز الطبي</title>
    <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@auth
    @php
        $all = array_keys(\App\Models\User::ROLES);
        // [العنوان، الروابط]؛ المجموعة ذات الرابط الواحد تظهر رابطاً مباشراً
        $menu = [
            ['الرئيسية', [['home', 'الرئيسية', $all]]],
            ['قائمة اليوم', [['queue', 'قائمة اليوم', ['admin','receptionist','nurse','doctor']]]],
            ['المواعيد', [
                ['appointments.index', 'كل المواعيد', ['admin','receptionist']],
                ['appointments.calendar', 'التقويم الأسبوعي', ['admin','receptionist']],
                ['waitlist.index', 'قائمة الانتظار', ['admin','receptionist']],
                ['risk.index', 'مخاطر الغياب', ['admin','receptionist']],
                ['schedules.index', 'دوام الأطباء', ['admin','receptionist','doctor']],
            ]],
            ['المرضى', [['patients.index', 'المرضى', ['admin','receptionist']]]],
            ['المخبر والأشعة', [['orders.index', 'المخبر والأشعة', ['admin','lab_tech','radiology_tech']]]],
            ['الصيدلية', [
                ['pharmacy.index', 'صرف الوصفات', ['admin','pharmacist']],
                ['medicines.index', 'الأدوية والمخزون', ['admin','pharmacist']],
            ]],
            ['المالية', [
                ['invoices.index', 'الفواتير', ['admin','receptionist','accountant']],
                ['expenses.index', 'المصاريف', ['admin','accountant']],
                ['reports.index', 'التقارير', ['admin','accountant']],
            ]],
            ['الإدارة', [
                ['users.index', 'المستخدمون', ['admin']],
                ['departments.index', 'الأقسام', ['admin']],
                ['clinics.index', 'العيادات', ['admin']],
                ['specialties.index', 'الاختصاصات', ['admin']],
                ['leaves.index', 'إجازات الأطباء', ['admin']],
                ['tests.index', 'أنواع التحاليل والأشعة', ['admin']],
                ['services.index', 'الخدمات والأسعار', ['admin']],
                ['insurances.index', 'شركات التأمين', ['admin']],
                ['ai.simulation', 'محاكاة الجدولة', ['admin']],
                ['ai.model', 'نموذج التنبؤ', ['admin']],
                ['activity', 'سجل العمليات', ['admin']],
                ['settings', 'الإعدادات', ['admin']],
            ]],
        ];
        $unread = \App\Models\Notice::where('user_id', auth()->id())->whereNull('read_at')->count();
        $current = request()->route()?->getName() ?? '';
        $isActive = fn (string $route) => $route === $current
            || (str_ends_with($route, '.index') && str_starts_with($current, substr($route, 0, -5)) && $current !== 'appointments.calendar');
    @endphp
    <header class="masthead">
        <div class="in">
            <button type="button" class="btn ghost sm menu-btn" aria-label="القائمة" onclick="document.getElementById('menu').classList.toggle('open')">@include('partials.icon', ['name' => 'menu'])</button>
            <a class="brand" href="{{ route('home') }}"><img src="{{ asset('img/logo.svg') }}" alt="">{{ \App\Models\Setting::get('center_name') }}</a>
            <span class="spacer"></span>
            @if (auth()->user()->hasRole('admin', 'receptionist', 'nurse', 'doctor', 'accountant'))
                <form class="search" action="{{ route('search') }}">
                    <input name="q" placeholder="ابحث عن مريض بالاسم أو الهاتف" value="{{ request()->routeIs('search') ? request('q') : '' }}" required>
                </form>
            @endif
            <a class="bell" href="{{ route('notices.index') }}" aria-label="الإشعارات">@include('partials.icon', ['name' => 'bell'])@if ($unread)<b>{{ $unread }}</b>@endif</a>
            <a class="who" href="{{ route('profile') }}" title="حسابي">{{ auth()->user()->name }}<small>{{ auth()->user()->roleName() }}</small></a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn ghost sm">خروج</button>
            </form>
        </div>
    </header>
    <nav class="menu" id="menu">
        <div class="in">
            @foreach ($menu as [$group, $links])
                @php $visible = array_values(array_filter($links, fn ($l) => auth()->user()->hasRole(...$l[2]))); @endphp
                @if (count($visible) === 1)
                    <a href="{{ route($visible[0][0]) }}" @class(['active' => $isActive($visible[0][0])])>{{ $visible[0][1] }}</a>
                @elseif ($visible)
                    <details>
                        <summary @class(['active' => collect($visible)->contains(fn ($l) => $isActive($l[0]))])>{{ $group }}</summary>
                        <div class="drop">
                            @foreach ($visible as [$route, $label])
                                <a href="{{ route($route) }}" @class(['active' => $isActive($route)])>{{ $label }}</a>
                            @endforeach
                        </div>
                    </details>
                @endif
            @endforeach
        </div>
    </nav>
@else
    <header class="guest-top">
        <a class="brand" href="{{ route('booking.create') }}"><img src="{{ asset('img/logo.svg') }}" alt="">{{ \App\Models\Setting::get('center_name') }}</a>
        <nav>
            <a href="{{ route('booking.create') }}" @class(['active' => request()->routeIs('booking.create')])>حجز موعد</a>
            <a href="{{ route('booking.track') }}" @class(['active' => request()->routeIs('booking.track')])>متابعة موعد</a>
            <a href="{{ route('login') }}" @class(['active' => request()->routeIs('login')])>دخول الموظفين</a>
        </nav>
    </header>
@endauth
<main>
    @if (session('success')) <div class="alert ok">{{ session('success') }}</div> @endif
    @if (session('error')) <div class="alert err">{{ session('error') }}</div> @endif
    @if ($errors->any())
        <div class="alert err">
            @foreach ($errors->all() as $error) <div>{{ $error }}</div> @endforeach
        </div>
    @endif
    @yield('content')
</main>
<script>
    addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach(f => delete f.dataset.sent));
    // القوائم المنسدلة: واحدة مفتوحة، وتغلق عند الضغط خارجها أو Escape
    const closeMenus = keep => document.querySelectorAll('.menu details[open]').forEach(d => d !== keep && d.removeAttribute('open'));
    document.addEventListener('click', e => closeMenus(e.target.closest('.menu details')));
    document.addEventListener('keydown', e => e.key === 'Escape' && closeMenus());
    // تأكيد قبل الحذف أو الإلغاء
    document.addEventListener('submit', e => {
        if (e.target.dataset.confirm && !confirm(e.target.dataset.confirm)) return e.preventDefault();
        // منع الإرسال المكرر عند الضغط مرتين
        if (e.target.method === 'post') {
            if (e.target.dataset.sent) return e.preventDefault();
            e.target.dataset.sent = '1';
        }
    });
</script>
</body>
</html>
