<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Doctor Portal') — HIS</title>
<style>
:root{--p:#0e7490;--p2:#155e75;--bg:#f0f7fa;--card:#fff;--line:#dbe7ec;--ok:#1a9e5c;--warn:#d97706;--bad:#dc2626;}
*{box-sizing:border-box;margin:0;font-family:system-ui,-apple-system,'Segoe UI',sans-serif}
body{background:var(--bg);color:#1f2937;font-size:15px}
a{color:var(--p);text-decoration:none}
.top{background:linear-gradient(135deg,var(--p),var(--p2));color:#fff;padding:14px 16px;display:flex;align-items:center;gap:12px;position:sticky;top:0;z-index:5}
.top .logo{font-weight:800;font-size:18px}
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
.btn.sec{background:#e3eef2;color:var(--p2)}.btn.sm{padding:5px 10px;font-size:12.5px}.btn.danger{background:var(--bad)}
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
.muted{color:#64748b;font-size:13px}
ul.list{list-style:none;padding:0}ul.list li{padding:8px 0;border-bottom:1px solid var(--line);font-size:14px}
.row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.sp{flex:1}
.center{max-width:420px;margin:40px auto}
h1.pg{font-size:20px;margin-bottom:12px}
h2.sec{font-size:16px;margin:18px 0 8px;color:var(--p2)}
.cal td{height:90px;vertical-align:top;width:14.2%}
.cal .dnum{font-size:11px;font-weight:700;color:#64748b}
.cal .today{background:#e0f2fe}
.cal .ent{font-size:11px;background:#cffafe;border-radius:4px;padding:2px 4px;margin-top:3px}
@media(max-width:560px){.wrap{padding:10px}.cal td{height:60px}}
</style>
</head>
<body>
@auth('doctor')
<div class="top">
 <div class="logo">Doctor Portal</div>
 <div class="sp"></div>
 <a class="tb" href="{{ route('doctor.notifications') }}">Alerts @if($unread ?? 0)<b style="background:#f59e0b;border-radius:99px;padding:0 6px;font-size:11px">{{ $unread }}</b>@endif</a>
 <form method="POST" action="{{ route('doctor.logout') }}" style="display:inline">@csrf<button class="tb" style="background:none;border:0;color:#fff;cursor:pointer">Logout</button></form>
</div>
@endauth
<div class="wrap">@yield('content')</div>
</body>
</html>
