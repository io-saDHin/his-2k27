<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0e6ba8">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="manifest" href="/manifest.json">
<link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
<link rel="apple-touch-icon" href="/icons/icon-192.png">
<title>@yield('title', 'Patient Portal') — HIS</title>
<style>
:root{--p:#0e6ba8;--p2:#0a4f7d;--bg:#f2f5f9;--card:#fff;--line:#dfe6ee;--ok:#1a9e5c;--warn:#d97706;--bad:#dc2626;}
*{box-sizing:border-box;margin:0;font-family:system-ui,-apple-system,'Segoe UI',sans-serif}
body{background:var(--bg);color:#1f2937;font-size:15px}
a{color:var(--p);text-decoration:none}
.top{background:linear-gradient(135deg,var(--p),var(--p2));color:#fff;padding:14px 16px;display:flex;align-items:center;gap:12px;position:sticky;top:0;z-index:5}
.top .logo{font-weight:800;font-size:18px;letter-spacing:.5px}
.top .sp{flex:1}
.top a.tb{color:#fff;font-size:13px;padding:6px 10px;border-radius:8px;background:rgba(255,255,255,.15)}
.wrap{max-width:960px;margin:0 auto;padding:16px}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:16px;margin-bottom:14px}
.card h3{font-size:15px;margin-bottom:10px;color:var(--p2)}
table{width:100%;border-collapse:collapse;font-size:13.5px}
th,td{padding:8px 6px;border-bottom:1px solid var(--line);text-align:left}
th{color:#64748b;font-weight:600;font-size:12px;text-transform:uppercase}
.badge{display:inline-block;padding:2px 8px;border-radius:99px;font-size:11.5px;font-weight:700}
.b-ok{background:#dcfce7;color:#166534}.b-warn{background:#fef3c7;color:#92400e}.b-bad{background:#fee2e2;color:#991b1b}.b-info{background:#e0f2fe;color:#075985}
.btn{display:inline-block;background:var(--p);color:#fff;border:0;border-radius:8px;padding:9px 16px;font-size:14px;font-weight:600;cursor:pointer}
.btn.sec{background:#e8eef5;color:var(--p2)}.btn.sm{padding:5px 10px;font-size:12.5px}.btn.danger{background:var(--bad)}
input,select,textarea{width:100%;padding:9px 10px;border:1px solid var(--line);border-radius:8px;font-size:14px;margin-bottom:10px;background:#fff}
label{font-size:12.5px;font-weight:600;color:#475569;display:block;margin-bottom:3px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:14px;text-align:center}
.stat .n{font-size:24px;font-weight:800;color:var(--p2)}.stat .l{font-size:12px;color:#64748b}
.flash{padding:10px 14px;border-radius:8px;margin-bottom:12px;font-size:14px}
.flash.ok{background:#dcfce7;color:#166534}.flash.err{background:#fee2e2;color:#991b1b}
.errs{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:10px 14px;border-radius:8px;margin-bottom:12px;font-size:13.5px}
.nav{display:flex;gap:8px;overflow-x:auto;padding:4px 0 10px}
.nav a{white-space:nowrap;background:var(--card);border:1px solid var(--line);border-radius:99px;padding:7px 14px;font-size:13px;font-weight:600;color:#334155}
.nav a.on{background:var(--p);color:#fff;border-color:var(--p)}
.muted{color:#64748b;font-size:13px}
ul.list{list-style:none;padding:0}ul.list li{padding:8px 0;border-bottom:1px solid var(--line);font-size:14px}
.row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.sp{flex:1}
@media(max-width:560px){.wrap{padding:10px}table{font-size:12.5px}th,td{padding:6px 4px}}
.center{max-width:420px;margin:40px auto}
h1.pg{font-size:20px;margin-bottom:12px}
h2.sec{font-size:16px;margin:18px 0 8px;color:var(--p2)}
.print-only{display:none}
@media print{
 body{background:#fff}.no-print,.top,.nav{display:none!important}
 .card{border:0;padding:0}.wrap{max-width:100%}
}
</style>
</head>
<body>
@auth('portal')
<div class="top">
 <div class="logo">HIS Portal</div>
 <div class="sp"></div>
 <a class="tb" href="{{ route('portal.notifications') }}">Alerts @if($unread ?? 0)<b style="background:#f59e0b;border-radius:99px;padding:0 6px;font-size:11px">{{ $unread }}</b>@endif</a>
 <a class="tb" href="{{ route('portal.qr') }}">Check-in QR</a>
 <form method="POST" action="{{ route('portal.logout') }}" style="display:inline">@csrf<button class="tb" style="background:none;border:0;color:#fff;cursor:pointer">Logout</button></form>
</div>
@endauth
<div class="wrap">
 @yield('content')
</div>
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
</script>
</body>
</html>
