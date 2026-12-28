@php
$paths = [
    'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
    'queue' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
    'patients' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M17 4a4 4 0 010 8M18 15c2.5.6 4 2.6 4 6"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'flask' => '<path d="M9 3h6M10 3v6l-5 9a2 2 0 002 3h10a2 2 0 002-3l-5-9V3M7.5 15h9"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-6 8-6s8 2 8 6"/>',
    'building' => '<path d="M4 21V5a2 2 0 012-2h8a2 2 0 012 2v16M16 9h2a2 2 0 012 2v10M2 21h20M8 7h4M8 11h4M8 15h4"/>',
    'clinic' => '<path d="M6 3v6a5 5 0 0010 0V3M4 3h4M14 3h4M11 14v2a5 5 0 0010 0v-1"/><circle cx="21" cy="12" r="2"/>',
    'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
    'scan' => '<path d="M4 8V5a1 1 0 011-1h3M16 4h3a1 1 0 011 1v3M20 16v3a1 1 0 01-1 1h-3M8 20H5a1 1 0 01-1-1v-3M7 12h10"/>',
    'pulse' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
    'money' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01M18 12h.01"/>',
    'receipt' => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2zM9 8h6M9 12h6"/>',
    'pill' => '<path d="M10.5 3.5a5 5 0 017 7l-7 7a5 5 0 01-7-7zM7 7l7 7"/>',
    'chart' => '<path d="M4 4v16h16M8 16v-5M12 16V8M16 16v-7"/>',
    'bell' => '<path d="M6 9a6 6 0 0112 0c0 6 2 8 2 8H4s2-2 2-8M10 21h4"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
    'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
];
@endphp
<svg class="i" viewBox="0 0 24 24" aria-hidden="true">{!! $paths[$name] !!}</svg>
