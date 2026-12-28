<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f766e">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <title>@yield('title', 'HIS') — {{ \App\Models\Setting::get('hospital.name', 'Hospital') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            var t = localStorage.getItem('his-theme');
            if (!t) t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', t);
            if (localStorage.getItem('his-sidebar') === 'rail' && window.innerWidth > 900) {
                document.documentElement.classList.add('sidebar-rail');
            }
        })();
    </script>
    <style>
        :root {
            --primary:#0f766e; --primary-dark:#115e59;
            --bg:#f1f5f9; --card:#ffffff; --text:#1e293b; --muted:#64748b;
            --border:#e2e8f0; --thead:#f8fafc; --hover:#f8fafc; --input-bg:#ffffff;
            --sidebar:#0f172a; --sidebar-text:#cbd5e1; --sidebar-active:#0f766e;
            --shadow:0 1px 3px rgba(15,23,42,.08);
            --sidebar-w:264px; --sidebar-rail-w:64px; --topbar-h:58px;
        }
        html[data-theme="dark"] {
            --bg:#0b1120; --card:#111a2e; --text:#e2e8f0; --muted:#94a3b8;
            --border:#243149; --thead:#16213a; --hover:#16213a; --input-bg:#0f172a;
            --sidebar:#0a0f1e; --sidebar-text:#94a3b8; --sidebar-active:#0f766e;
            --shadow:0 1px 3px rgba(0,0,0,.4);
        }
        * { box-sizing:border-box; margin:0; padding:0; }
        html { -webkit-text-size-adjust:100%; }
        body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background:var(--bg); color:var(--text); display:flex; min-height:100vh; }
        a { color:var(--primary); text-decoration:none; }

        /* ============ SIDEBAR ============ */
        .sidebar { width:var(--sidebar-w); background:var(--sidebar); color:var(--sidebar-text); flex-shrink:0; display:flex; flex-direction:column; position:sticky; top:0; height:100vh; height:100dvh; overflow-y:auto; overflow-x:hidden; transition:width .22s ease, transform .25s ease; z-index:60; }
        .sidebar .brand { padding:16px 18px; color:#fff; font-weight:700; font-size:18px; border-bottom:1px solid #1e293b; display:flex; align-items:center; justify-content:space-between; gap:8px; position:sticky; top:0; background:var(--sidebar); z-index:2; }
        .sidebar .brand small { display:block; font-weight:400; font-size:11px; color:#64748b; margin-top:2px; }
        .brand-mark { display:none; font-size:20px; color:#fff; }
        .nav-scroll { flex:1; padding-bottom:16px; }

        /* Collapsible nav sections */
        .nav-section { border-bottom:1px solid #1e293b22; }
        .nav-section-toggle { width:100%; display:flex; align-items:center; justify-content:space-between; gap:8px; padding:13px 18px 7px; background:none; border:none; color:#64748b; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.09em; cursor:pointer; font-family:inherit; }
        .nav-section-toggle:hover { color:#94a3b8; }
        .nav-section-toggle .chev { transition:transform .2s ease; font-size:10px; }
        .nav-section.open .nav-section-toggle .chev { transform:rotate(180deg); }
        .nav-section-body { display:none; padding-bottom:6px; }
        .nav-section.open .nav-section-body { display:block; }
        .nav-section-body .nav-link:first-child { margin-top:2px; }

        .sidebar a.nav-link { display:block; padding:8px 18px; color:var(--sidebar-text); font-size:14px; }
        .sidebar a.nav-link:hover { background:#1e293b; color:#fff; }
        .sidebar a.nav-link.active { background:var(--sidebar-active); color:#fff; box-shadow:inset 3px 0 0 #2dd4bf; }
        .sidebar a.nav-link .lbl { display:flex; align-items:center; gap:10px; min-width:0; }
        .sidebar a.nav-link .ic { width:34px; height:22px; display:inline-flex; align-items:center; justify-content:center; background:#1e293b; border-radius:4px; font-size:10px; font-weight:700; flex-shrink:0; }
        .sidebar a.nav-link.active .ic { background:rgba(255,255,255,.2); }
        .sidebar a.nav-link .lbl span:last-child { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .sidebar a.nav-link .url { display:block; font-size:10px; color:#475569; margin:1px 0 0 44px; font-family:ui-monospace,monospace; }
        .sidebar a.nav-link.active .url, .sidebar a.nav-link:hover .url { color:rgba(255,255,255,.55); }

        /* Sidebar rail (collapsed icons) */
        html.sidebar-rail .sidebar { width:var(--sidebar-rail-w); }
        html.sidebar-rail .brand small, html.sidebar-rail .brand .brand-text, html.sidebar-rail .nav-section-toggle, html.sidebar-rail .nav-link .lbl span:last-child, html.sidebar-rail .nav-link .url, html.sidebar-rail .nav-filter-wrap { display:none !important; }
        html.sidebar-rail .brand { justify-content:center; padding:16px 8px; }
        html.sidebar-rail .brand-mark { display:block; }
        html.sidebar-rail .nav-section { border-bottom:none; }
        html.sidebar-rail .nav-section-body { display:block !important; }
        html.sidebar-rail .sidebar a.nav-link { padding:10px 0; text-align:center; }
        html.sidebar-rail .sidebar a.nav-link .ic { margin:0 auto; }
        html.sidebar-rail .sidebar a.nav-link .lbl { justify-content:center; }

        /* Mobile drawer */
        .nav-overlay { display:none; position:fixed; inset:0; background:rgba(2,6,23,.55); z-index:55; opacity:0; transition:opacity .25s; }
        .nav-overlay.show { display:block; opacity:1; }

        /* ============ MAIN / TOPBAR ============ */
        .main { flex:1; min-width:0; display:flex; flex-direction:column; }
        .topbar { background:var(--card); border-bottom:1px solid var(--border); padding:10px 20px; min-height:var(--topbar-h); display:flex; justify-content:space-between; align-items:center; gap:12px; box-shadow:var(--shadow); position:sticky; top:0; z-index:50; }
        .topbar h1 { font-size:17px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .topbar-right { display:flex; align-items:center; gap:10px; flex-shrink:0; }
        .icon-btn { background:var(--card); border:1px solid var(--border); border-radius:8px; min-width:40px; height:40px; padding:0 10px; cursor:pointer; font-size:17px; display:inline-flex; align-items:center; justify-content:center; color:var(--text); }
        .icon-btn:hover { background:var(--hover); }
        .content { padding:22px; flex:1; }

        /* ============ COMPONENTS ============ */
        .card { background:var(--card); border:1px solid var(--border); border-radius:10px; padding:18px; margin-bottom:18px; box-shadow:var(--shadow); overflow-x:auto; }
        .card h3 { margin-bottom:12px; }
        table { width:100%; border-collapse:collapse; font-size:14px; }
        .table-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
        th { text-align:left; padding:10px 12px; background:var(--thead); border-bottom:2px solid var(--border); font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); white-space:nowrap; }
        td { padding:10px 12px; border-bottom:1px solid var(--border); vertical-align:top; }
        tr:hover td { background:var(--hover); }
        .btn { display:inline-block; padding:9px 16px; border-radius:6px; font-size:14px; font-weight:600; border:1px solid transparent; cursor:pointer; text-align:center; }
        .btn-primary { background:var(--primary); color:#fff; }
        .btn-primary:hover { background:var(--primary-dark); }
        .btn-outline { border-color:var(--border); color:var(--text); background:var(--card); }
        .btn-outline:hover { background:var(--hover); }
        .btn-danger { background:#dc2626; color:#fff; }
        .btn-sm { padding:5px 10px; font-size:12px; }
        .actions { display:flex; gap:8px; margin-bottom:16px; align-items:center; flex-wrap:wrap; }
        .form-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:14px; }
        .field { display:flex; flex-direction:column; gap:4px; min-width:0; }
        .field.full { grid-column:1/-1; }
        .field label { font-size:13px; font-weight:600; color:var(--muted); }
        .field label .req { color:#dc2626; }
        .field input[type=text], .field input[type=date], .field input[type=email], .field input[type=number], .field input[type=password], .field input[type=time], .field input[type=datetime-local], .field select, .field textarea {
            padding:10px 12px; border:1px solid var(--border); border-radius:6px; font-size:14px; background:var(--input-bg); color:var(--text); width:100%; min-height:42px; }
        .field textarea { min-height:80px; resize:vertical; }
        .field input:focus, .field select:focus, .field textarea:focus { outline:2px solid var(--primary); outline-offset:-1px; border-color:var(--primary); }
        .field select option { background:var(--card); color:var(--text); }
        .field .error { color:#dc2626; font-size:12px; }
        .badge { display:inline-block; padding:3px 10px; border-radius:99px; font-size:12px; font-weight:600; background:#33415522; color:var(--text); }
        html[data-theme="dark"] .badge { background:#33415555; }
        .badge.green { background:#dcfce7; color:#166534; }
        html[data-theme="dark"] .badge.green { background:#14532d55; color:#86efac; }
        .badge.red { background:#fee2e2; color:#991b1b; }
        html[data-theme="dark"] .badge.red { background:#7f1d1d55; color:#fca5a5; }
        .badge.blue { background:#dbeafe; color:#1e40af; }
        html[data-theme="dark"] .badge.blue { background:#1e3a8a55; color:#93c5fd; }
        .badge.amber { background:#fef3c7; color:#92400e; }
        html[data-theme="dark"] .badge.amber { background:#78350f55; color:#fcd34d; }
        .alert { padding:12px 16px; border-radius:8px; margin-bottom:16px; font-size:14px; }
        .alert.success { background:#dcfce7; color:#166534; }
        html[data-theme="dark"] .alert.success { background:#14532d55; color:#86efac; }
        .alert.error { background:#fee2e2; color:#991b1b; }
        html[data-theme="dark"] .alert.error { background:#7f1d1d55; color:#fca5a5; }
        .stats { display:grid; grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:14px; margin-bottom:20px; }
        .stat { background:var(--card); border:1px solid var(--border); border-radius:10px; padding:14px; box-shadow:var(--shadow); min-width:0; }
        .stat .num { font-size:26px; font-weight:700; color:var(--primary); overflow:hidden; text-overflow:ellipsis; }
        .stat .lbl { font-size:12px; color:var(--muted); margin-top:4px; }

        /* Module tile grid (dashboard / module launcher) */
        .module-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(130px,1fr)); gap:10px; }
        .module-tile { display:flex; flex-direction:column; align-items:center; gap:6px; padding:16px 10px; border:1px solid var(--border); border-radius:10px; background:var(--card); color:var(--text); text-align:center; transition:border-color .15s, transform .15s, box-shadow .15s; }
        .module-tile:hover { border-color:var(--primary); transform:translateY(-2px); box-shadow:0 4px 12px rgba(15,23,42,.10); text-decoration:none; color:var(--text); }
        .module-ic { width:42px; height:42px; border-radius:10px; background:var(--primary); color:#fff; display:inline-flex; align-items:center; justify-content:center; font-size:13px; font-weight:700; }
        .module-name { font-size:13px; font-weight:600; line-height:1.25; }
        .muted { color:var(--muted); font-size:13px; }
        .pagination { margin-top:16px; display:flex; gap:6px; flex-wrap:wrap; }
        .pagination a, .pagination span { padding:7px 12px; border:1px solid var(--border); border-radius:6px; font-size:13px; background:var(--card); color:var(--text); }
        .pagination .active span, .pagination span[aria-current] { background:var(--primary); color:#fff; border-color:var(--primary); }
        .checkbox-field { flex-direction:row; align-items:center; gap:8px; }
        .checkbox-field input { width:18px; height:18px; }
        .theme-toggle { background:var(--card); border:1px solid var(--border); border-radius:8px; width:40px; height:40px; cursor:pointer; font-size:16px; display:flex; align-items:center; justify-content:center; color:var(--text); }
        .theme-toggle:hover { background:var(--hover); }

        /* Nav filter */
        .nav-filter-wrap { padding:10px 14px 6px; }
        .nav-filter-wrap input { width:100%; padding:8px 12px; border-radius:6px; border:1px solid #243149; background:#0b1220; color:#e2e8f0; font-size:13px; }
        .nav-filter-wrap input::placeholder { color:#475569; }
        .nav-filter-wrap input:focus { outline:2px solid var(--primary); border-color:var(--primary); }
        .nav-link.hidden-by-filter { display:none; }

        /* ============ RESPONSIVE ============ */
        @media (max-width:1100px) {
            .stats { grid-template-columns:repeat(auto-fill,minmax(130px,1fr)); }
            .content { padding:16px; }
        }
        @media (max-width:900px) {
            body { display:block; }
            .sidebar { position:fixed; left:0; top:0; bottom:0; transform:translateX(-105%); box-shadow:4px 0 24px rgba(0,0,0,.35); width:min(300px, 85vw); }
            body.nav-open .sidebar { transform:translateX(0); }
            body.nav-open .nav-overlay { display:block; opacity:1; }
            html.sidebar-rail .sidebar { width:min(300px, 85vw); }
            html.sidebar-rail .brand small, html.sidebar-rail .brand .brand-text, html.sidebar-rail .nav-section-toggle, html.sidebar-rail .nav-link .lbl span:last-child, html.sidebar-rail .nav-link .url, html.sidebar-rail .nav-filter-wrap { display:block !important; }
            html.sidebar-rail .sidebar a.nav-link { padding:8px 18px; text-align:left; }
            html.sidebar-rail .sidebar a.nav-link .lbl { justify-content:flex-start; }
            html.sidebar-rail .brand { justify-content:space-between; }
            .nav-burger { display:inline-flex !important; }
        }
        @media (min-width:901px) {
            .nav-burger { display:none !important; }
            .nav-overlay { display:none !important; }
        }
        @media (max-width:560px) {
            .topbar { padding:8px 12px; }
            .topbar h1 { font-size:15px; }
            .content { padding:12px; }
            .card { padding:14px; }
            .stats { grid-template-columns:repeat(2,1fr); gap:10px; }
            .stat .num { font-size:22px; }
            .form-grid { grid-template-columns:1fr; }
            .actions .btn, .actions form { width:100%; }
            .actions .btn { margin-bottom:4px; }
            td, th { padding:8px 8px; font-size:13px; }
            .btn { min-height:40px; }
            .topbar-right .muted { display:none; }
        }

        /* Print: hide chrome */
        @media print {
            body { display:block; background:#fff; }
            .sidebar, .topbar, .nav-overlay, .no-print { display:none !important; }
            .main { display:block; }
            .content { padding:0; }
            .card { box-shadow:none; border:1px solid #ccc; break-inside:avoid; }
            a { color:#000; }
        }
    </style>
</head>
<body>
<div class="nav-overlay" id="navOverlay"></div>
<aside class="sidebar" id="sidebar">
    <div class="brand">
        <div><span class="brand-mark">H</span><span class="brand-text">HIS<small>Hospital Information System</small></span></div>
    </div>
    <div class="nav-filter-wrap" id="navFilterWrap">
        <input type="text" id="navFilter" placeholder="Filter menu…" autocomplete="off">
    </div>
    <div class="nav-scroll">
        <nav id="mainNav">
            <a class="nav-link {{ request()->is('/') ? 'active' : '' }}" href="/"><span class="lbl"><span class="ic">⌂</span><span>Dashboard</span></span><span class="url">/</span></a>

            @php
                $groups = collect(config('his.modules'))->groupBy(fn($m) => $m['group'] ?? 'Other', true);
                $dashLinks = [
                    ['emr*', route('emr.dashboard'), 'EM', 'EMR / OPD', '/emr'],
                    ['ipd/beds', route('ipd.beds'), 'BD', 'Bed Layout', '/ipd/beds'],
                    ['hrm/dashboard', route('hrm.dashboard'), 'HR', 'HRM Dashboard', '/hrm/dashboard'],
                    ['lis/dashboard', route('lis.dashboard'), 'LS', 'LIS Dashboard', '/lis/dashboard'],
                    ['pharmacy/dashboard', route('pharmacy.dashboard'), 'PH', 'Pharmacy', '/pharmacy/dashboard'],
                    ['billing*', route('billing.dashboard'), 'BL', 'Billing & Accounts', '/billing'],
                    ['tracking*', route('tracking.dashboard'), 'ST', 'Status Tracking', '/tracking'],
                    ['emergency*', route('emergency.index'), 'ER', 'Emergency', '/emergency'],
                    ['ot*', route('ot.index'), 'OT', 'Operating Theater', '/ot'],
                    ['telehealth*', route('telehealth.index'), 'TC', 'Telehealth', '/telehealth'],
                    ['cafeteria*', route('cafeteria.index'), 'CF', 'Cafeteria', '/cafeteria'],
                    ['facilities*', route('facilities.index'), 'FC', 'Facilities', '/facilities'],
                    ['pacs*', route('pacs.index'), 'IM', 'PACS / Imaging', '/pacs'],
                    ['health-cards*', route('healthcards.index'), 'HC', 'Health Cards', '/health-cards'],
                    ['reports/*', route('reports.daybook'), 'RP', 'Reports', '/reports/*'],
                    ['zkeco', route('zkeco.dashboard'), 'ZK', 'ZKTeco Devices', '/zkeco'],
                    ['admin', route('admin.dashboard'), 'AD', 'Administration', '/admin'],
                ];
            @endphp

            <div class="nav-section" data-section="dashboards">
                <button type="button" class="nav-section-toggle"><span>Dashboards</span><span class="chev">▾</span></button>
                <div class="nav-section-body">
                    @foreach($dashLinks as [$pat, $href, $ic, $name, $url])
                    <a class="nav-link {{ request()->is($pat) ? 'active' : '' }}" href="{{ $href }}"><span class="lbl"><span class="ic">{{ $ic }}</span><span>{{ $name }}</span></span><span class="url">{{ $url }}</span></a>
                    @endforeach
                </div>
            </div>

            @foreach($groups as $gname => $mods)
            @php $gkey = 'g-'.\Illuminate\Support\Str::slug($gname); @endphp
            <div class="nav-section" data-section="{{ $gkey }}">
                <button type="button" class="nav-section-toggle"><span>{{ $gname }}</span><span class="chev">▾</span></button>
                <div class="nav-section-body">
                    @foreach($mods as $key => $mod)
                    <a class="nav-link {{ request()->is('his/'.$key.'*') ? 'active' : '' }}" href="{{ route('his.index', $key) }}">
                        <span class="lbl"><span class="ic">{{ $mod['icon'] ?? '•' }}</span><span>{{ $mod['name'] }}</span></span>
                        <span class="url">/his/{{ $key }}</span>
                    </a>
                    @endforeach
                </div>
            </div>
            @endforeach
        </nav>
    </div>
</aside>
<div class="main">
    <div class="topbar">
        <div style="display:flex;align-items:center;gap:10px;min-width:0">
            <button class="icon-btn nav-burger" id="navToggle" type="button" aria-label="Toggle menu">☰</button>
            <h1>@yield('title', 'Dashboard')</h1>
        </div>
        <div class="topbar-right">
            @php $staffUnread = \App\Models\StaffNotification::where(fn($q)=>$q->where('user_id', auth()->id())->orWhereNull('user_id'))->whereNull('read_at')->count(); @endphp
            <a href="{{ route('notifications.index') }}" class="icon-btn" title="Notifications" style="position:relative;text-decoration:none;color:inherit">
                🔔 @if($staffUnread)<span style="position:absolute;top:-4px;right:-6px;background:#dc2626;color:#fff;border-radius:99px;font-size:10px;padding:1px 5px;font-weight:700">{{ $staffUnread }}</span>@endif
            </a>
            <button class="theme-toggle" id="themeToggle" type="button" title="Toggle dark/light mode" aria-label="Toggle theme">🌙</button>
            <span class="muted">{{ auth()->user()->name ?? '' }}</span>
            <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf
                <button class="btn btn-outline btn-sm" type="submit">Logout</button>
            </form>
        </div>
    </div>
    <div class="content">
        @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert error"><ul style="margin-left:18px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </div>
</div>
<script>
    (function () {
        var root = document.documentElement;
        var body = document.body;
        var MOBILE = window.matchMedia('(max-width: 900px)');

        /* ---------- theme ---------- */
        var themeBtn = document.getElementById('themeToggle');
        function paintTheme() {
            themeBtn.textContent = root.getAttribute('data-theme') === 'dark' ? '☀️' : '🌙';
        }
        themeBtn.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            localStorage.setItem('his-theme', next);
            paintTheme();
        });
        paintTheme();

        /* ---------- collapsible nav sections ---------- */
        var sections = Array.prototype.slice.call(document.querySelectorAll('.nav-section'));
        var stored = {};
        try { stored = JSON.parse(localStorage.getItem('his-nav-sections') || '{}'); } catch (e) {}

        function setSection(sec, open) {
            sec.classList.toggle('open', open);
        }
        sections.forEach(function (sec) {
            var id = sec.getAttribute('data-section');
            var hasActive = !!sec.querySelector('.nav-link.active');
            var open = id in stored ? stored[id] : hasActive;
            setSection(sec, open);
            sec.querySelector('.nav-section-toggle').addEventListener('click', function () {
                var nowOpen = !sec.classList.contains('open');
                setSection(sec, nowOpen);
                stored[id] = nowOpen;
                localStorage.setItem('his-nav-sections', JSON.stringify(stored));
            });
        });

        /* ---------- sidebar drawer / rail ---------- */
        var toggle = document.getElementById('navToggle');
        var overlay = document.getElementById('navOverlay');

        function closeDrawer() { body.classList.remove('nav-open'); }
        overlay.addEventListener('click', closeDrawer);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDrawer(); });
        // close drawer after tapping a link (mobile)
        document.querySelectorAll('#mainNav a.nav-link').forEach(function (a) {
            a.addEventListener('click', function () { if (MOBILE.matches) closeDrawer(); });
        });

        toggle.addEventListener('click', function () {
            if (MOBILE.matches) {
                body.classList.toggle('nav-open');
            } else {
                var rail = root.classList.toggle('sidebar-rail');
                localStorage.setItem('his-sidebar', rail ? 'rail' : 'open');
            }
        });
        // reset rail mode when switching back to desktop width
        MOBILE.addEventListener('change', function (e) {
            if (!e.matches) closeDrawer();
        });

        /* ---------- nav filter ---------- */
        var filter = document.getElementById('navFilter');
        filter.addEventListener('input', function () {
            var q = filter.value.trim().toLowerCase();
            document.querySelectorAll('#mainNav .nav-link').forEach(function (a) {
                a.classList.toggle('hidden-by-filter', q && a.textContent.toLowerCase().indexOf(q) === -1);
            });
            document.querySelectorAll('#mainNav .nav-section').forEach(function (sec) {
                var anyVisible = !!sec.querySelector('.nav-link:not(.hidden-by-filter)');
                sec.style.display = (!q || anyVisible) ? '' : 'none';
                if (q && anyVisible) setSection(sec, true);
            });
        });
    })();

    /* ---------- PWA service worker (static assets only — never caches HTML/API) ---------- */
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function () {});
        });
    }
</script>
@stack('scripts')
</body>
</html>
