<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — {{ \App\Models\Setting::get('hospital.name', 'Hospital Information System') }}</title>
    <script>
        (function () {
            var t = localStorage.getItem('his-theme');
            if (!t) t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <style>
        :root {
            --bg:#0f172a; --card:#ffffff; --text:#1e293b; --muted:#64748b;
            --border:#e2e8f0; --input-bg:#ffffff; --btn:#0f766e;
            --hero1:#0f766e; --hero2:#134e4a; --hero3:#1e3a5f;
        }
        html[data-theme="dark"] {
            --bg:#070b14; --card:#111a2e; --text:#e2e8f0; --muted:#94a3b8;
            --border:#243149; --input-bg:#0f172a;
        }
        * { box-sizing:border-box; }
        body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background:var(--bg); color:var(--text); margin:0; min-height:100vh; }
        .page { display:flex; min-height:100vh; }

        /* ---- hero panel ---- */
        .hero { flex:1.2; background:linear-gradient(135deg,var(--hero1) 0%,var(--hero2) 55%,var(--hero3) 100%); color:#fff; padding:56px 48px; display:flex; flex-direction:column; justify-content:center; position:relative; overflow:hidden; }
        .hero::before { content:''; position:absolute; width:520px; height:520px; border-radius:50%; background:rgba(255,255,255,.06); top:-160px; right:-120px; }
        .hero::after { content:''; position:absolute; width:380px; height:380px; border-radius:50%; background:rgba(94,234,212,.08); bottom:-120px; left:-80px; }
        .hero .brand { font-size:26px; font-weight:800; letter-spacing:-.5px; position:relative; }
        .hero .brand small { display:block; font-size:11px; font-weight:500; opacity:.7; letter-spacing:.14em; text-transform:uppercase; margin-top:4px; }
        .hero h1 { font-size:38px; line-height:1.18; margin:44px 0 14px; position:relative; max-width:520px; }
        .hero p.lead { font-size:16px; opacity:.85; max-width:460px; position:relative; line-height:1.6; }
        .features { margin-top:36px; display:grid; gap:14px; position:relative; max-width:460px; }
        .feat { display:flex; gap:12px; align-items:flex-start; font-size:14px; }
        .feat .ic { width:34px; height:34px; border-radius:10px; background:rgba(255,255,255,.14); display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0; }
        .feat b { display:block; font-size:14px; }
        .feat span { font-size:12.5px; opacity:.75; }
        .hero .foot { margin-top:44px; font-size:12px; opacity:.6; position:relative; }

        /* ---- form panel ---- */
        .panel { flex:1; display:flex; align-items:center; justify-content:center; padding:32px 20px; background:var(--bg); }
        .box { background:var(--card); padding:40px 36px; border-radius:16px; width:100%; max-width:400px; box-shadow:0 24px 60px rgba(2,6,23,.18); }
        .box h2 { font-size:22px; margin:0 0 4px; }
        .box .sub { color:var(--muted); font-size:13.5px; margin-bottom:24px; }
        label { display:block; font-size:12.5px; font-weight:600; margin:14px 0 5px; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; }
        input { width:100%; padding:12px 14px; border:1.5px solid var(--border); border-radius:10px; font-size:14.5px; box-sizing:border-box; background:var(--input-bg); color:var(--text); transition:border-color .15s; }
        input:focus { outline:none; border-color:var(--btn); }
        button { width:100%; margin-top:22px; padding:13px; background:var(--btn); color:#fff; border:none; border-radius:10px; font-size:15px; font-weight:700; cursor:pointer; letter-spacing:.02em; }
        button:hover { background:#115e59; }
        .err { background:#fee2e2; color:#991b1b; padding:11px 14px; border-radius:10px; font-size:13px; margin-bottom:14px; border:1px solid #fecaca; }
        html[data-theme="dark"] .err { background:#7f1d1d55; color:#fca5a5; border-color:#7f1d1d88; }
        .alt { margin-top:18px; text-align:center; font-size:13px; color:var(--muted); }
        .alt a { color:var(--btn); font-weight:600; text-decoration:none; }
        .links { margin-top:22px; display:flex; justify-content:space-between; font-size:12.5px; }
        .links a { color:var(--muted); text-decoration:none; }
        .links a:hover { color:var(--btn); }
        .theme-toggle { position:fixed; top:16px; right:16px; background:var(--card); border:1px solid var(--border); border-radius:10px; width:40px; height:40px; cursor:pointer; font-size:16px; z-index:5; box-shadow:0 2px 10px rgba(0,0,0,.12); }

        @media (max-width: 900px) {
            .hero { display:none; }
            .page { display:block; }
        }
    </style>
</head>
<body>
<button class="theme-toggle" id="themeToggle" type="button" title="Toggle theme">🌙</button>
<div class="page">
    <div class="hero">
        <div class="brand">{{ \App\Models\Setting::get('hospital.name', 'Rahat Anwar Hospital') }}<small>Hospital Management System</small></div>
        <h1>Quality healthcare, simplified.</h1>
        <p class="lead">One platform for OPD, IPD, laboratory, pharmacy, billing, HR and telemedicine — built for modern hospitals.</p>
        <div class="features">
            <div class="feat"><div class="ic">🏥</div><div><b>Full Hospital Operations</b><span>OPD/IPD, EMR, LIS, pharmacy &amp; billing</span></div></div>
            <div class="feat"><div class="ic">📊</div><div><b>Real-time Insights</b><span>Dashboards, MIS reports &amp; analytics</span></div></div>
            <div class="feat"><div class="ic">🔔</div><div><b>Patient Engagement</b><span>Portal, SMS alerts &amp; service tracking</span></div></div>
            <div class="feat"><div class="ic">🔒</div><div><b>Secure &amp; Role-based</b><span>Granular access control &amp; audit logs</span></div></div>
        </div>
        <div class="foot">© {{ date('Y') }} {{ \App\Models\Setting::get('hospital.name', 'Hospital') }} · All rights reserved</div>
    </div>

    <div class="panel">
        <div class="box">
            <h2>Welcome back</h2>
            <p class="sub">Sign in to your staff account</p>
            @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
                <button type="submit">Sign in</button>
            </form>
            <div class="links">
                <a href="{{ route('status.index') }}">Track service status</a>
                <a href="{{ route('portal.login') }}">Patient portal</a>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        var btn = document.getElementById('themeToggle');
        function paint() {
            var dark = document.documentElement.getAttribute('data-theme') === 'dark';
            btn.textContent = dark ? '☀️' : '🌙';
        }
        btn.addEventListener('click', function () {
            var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('his-theme', next);
            paint();
        });
        paint();
    })();
</script>
</body>
</html>
