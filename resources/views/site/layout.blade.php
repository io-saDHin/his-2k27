<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Hospital')</title>
<style>
 *{box-sizing:border-box;margin:0;padding:0}
 body{font-family:system-ui,-apple-system,'Segoe UI',sans-serif;color:#0f172a;background:#fff;line-height:1.6}
 .top{background:#fff;border-bottom:1px solid #e2e8f0;position:sticky;top:0;z-index:10}
 .top-in{max-width:1100px;margin:0 auto;display:flex;align-items:center;gap:24px;padding:14px 20px}
 .logo{font-size:19px;font-weight:800;color:#0f766e;text-decoration:none}
 .logo small{display:block;font-size:10px;font-weight:500;color:#64748b;letter-spacing:.08em;text-transform:uppercase}
 nav{margin-left:auto;display:flex;gap:18px;flex-wrap:wrap}
 nav a{color:#475569;text-decoration:none;font-size:14px;font-weight:500}
 nav a:hover{color:#0f766e}
 .hero{background:linear-gradient(120deg,#0f766e 0%,#134e4a 55%,#1e3a5f 100%);color:#fff;padding:70px 20px;text-align:center}
 .hero h1{font-size:40px;line-height:1.15;max-width:760px;margin:0 auto 14px}
 .hero p{font-size:17px;opacity:.85;max-width:620px;margin:0 auto 26px}
 .hero .cta{display:inline-block;background:#fff;color:#0f766e;padding:13px 30px;border-radius:10px;font-weight:700;text-decoration:none}
 .wrap{max-width:1100px;margin:0 auto;padding:50px 20px}
 h2.sec{font-size:24px;color:#0f172a;margin-bottom:6px}
 .sub{color:#64748b;font-size:14px;margin-bottom:26px}
 .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:18px}
 .card{border:1px solid #e2e8f0;border-radius:14px;padding:22px;background:#fff;box-shadow:0 1px 4px rgba(15,23,42,.05);transition:.2s}
 .card:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(15,23,42,.09)}
 .card h3{font-size:16px;margin-bottom:6px;color:#0f172a}
 .card p{font-size:13px;color:#64748b}
 .tag{display:inline-block;background:#ccfbf1;color:#0f766e;font-size:11px;font-weight:700;padding:3px 10px;border-radius:99px;margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em}
 .meta{font-size:12px;color:#94a3b8}
 .content{max-width:760px;margin:0 auto;padding:50px 20px;font-size:15px}
 .content h1{font-size:30px;margin-bottom:10px}
 .content h2,.content h3{margin:22px 0 8px;color:#0f766e}
 .content p{margin-bottom:14px;color:#334155}
 .content img{max-width:100%;border-radius:10px}
 footer{background:#0f172a;color:#94a3b8;text-align:center;padding:34px 20px;font-size:13px;margin-top:40px}
 footer a{color:#5eead4;text-decoration:none}
 @media(max-width:640px){.hero h1{font-size:28px}.top-in{flex-wrap:wrap}}
</style>
</head>
<body>
<header class="top">
 <div class="top-in">
  <a class="logo" href="{{ url('/site') }}">{{ $hospital ?? 'Hospital' }}<small>Management System</small></a>
  <nav>
   <a href="{{ url('/site') }}">Home</a>
   @foreach(($pages ?? collect()) as $p)<a href="{{ url('/site/page/'.$p->slug) }}">{{ $p->title }}</a>@endforeach
   <a href="{{ route('status.index') }}">Service Status</a>
   <a href="{{ route('portal.login') }}">Patient Portal</a>
  </nav>
 </div>
</header>
@yield('body')
<footer>
 © {{ date('Y') }} {{ $hospital ?? 'Hospital' }} · Powered by Hospital Management System ·
 <a href="{{ url('/site') }}">Website</a> · <a href="{{ route('status.index') }}">Track Services</a>
</footer>
</body>
</html>
