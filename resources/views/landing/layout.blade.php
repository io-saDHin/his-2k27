<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Rahat Anwar Hospital')</title>
<meta name="description" content="Rahat Anwar Hospital — multi-specialty healthcare: emergency, OPD, surgery, maternity, laboratory, radiology, ICU and more.">
<meta name="theme-color" content="#0f766e">
@vite(['resources/css/app.css', 'resources/js/landing.js'])
<style>
:root{
 --teal:#0f766e; --teal-d:#115e59; --violet:#7c3aed; --navy:#0f172a;
 --ink:#0f172a; --mut:#64748b; --line:#e2e8f0; --bg:#f8fafc;
 --grad:linear-gradient(120deg,#0f766e 0%,#0e7490 40%,#7c3aed 100%);
}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:'Instrument Sans',system-ui,-apple-system,'Segoe UI',sans-serif;color:var(--ink);background:#fff;line-height:1.6}
img{max-width:100%}
a{color:inherit}
.wrap{max-width:1180px;margin:0 auto;padding:0 22px}
section{padding:76px 0}
.sec-tag{display:inline-block;background:#ccfbf1;color:var(--teal);font-size:11px;font-weight:800;padding:4px 14px;border-radius:99px;letter-spacing:.09em;text-transform:uppercase;margin-bottom:10px}
.sec-tag.violet{background:#ede9fe;color:var(--violet)}
h2.sec{font-size:clamp(26px,3.4vw,38px);line-height:1.15;margin-bottom:8px}
.sub{color:var(--mut);max-width:640px;margin-bottom:34px;font-size:15px}

/* nav */
.nav{position:fixed;inset:0 0 auto;z-index:100;backdrop-filter:blur(14px);background:rgba(255,255,255,.82);border-bottom:1px solid rgba(226,232,240,.8)}
.nav-in{max-width:1280px;margin:0 auto;display:flex;align-items:center;gap:26px;padding:12px 22px}
.brand{display:flex;align-items:center;gap:11px;text-decoration:none}
.brand-ic{width:40px;height:40px;border-radius:12px;background:var(--grad);display:grid;place-items:center;color:#fff;font-size:20px;box-shadow:0 4px 14px rgba(15,118,110,.35)}
.brand b{font-size:17px;display:block;line-height:1.15}
.brand small{font-size:10px;color:var(--mut);letter-spacing:.1em;text-transform:uppercase}
.nav-links{display:flex;gap:4px;margin-left:auto;flex-wrap:wrap}
.nav-links a{padding:8px 13px;border-radius:9px;font-size:13.5px;font-weight:600;color:#334155;text-decoration:none;transition:.18s}
.nav-links a:hover{background:#f1f5f9;color:var(--teal)}
.nav-cta{display:flex;gap:10px;align-items:center}
.lang-switch{display:flex;border:1.5px solid var(--line);border-radius:10px;overflow:hidden;background:#fff}
.lang-switch a{padding:8px 13px;font-size:12.5px;font-weight:700;color:var(--mut);text-decoration:none;transition:.15s}
.lang-switch a.on{background:var(--grad);color:#fff}
.btn{display:inline-flex;align-items:center;gap:8px;padding:11px 22px;border-radius:11px;font-weight:700;font-size:14px;text-decoration:none;border:none;cursor:pointer;transition:.2s}
.btn-p{background:var(--grad);color:#fff;box-shadow:0 6px 18px rgba(15,118,110,.35)}
.btn-p:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(15,118,110,.45)}
.btn-o{background:#fff;color:var(--teal);border:1.5px solid #99f6e4}
.btn-o:hover{background:#f0fdfa}
.btn-ghost{background:rgba(255,255,255,.14);color:#fff;border:1.5px solid rgba(255,255,255,.45);backdrop-filter:blur(6px)}
.btn-ghost:hover{background:rgba(255,255,255,.25)}
.burger{display:none;background:none;border:none;font-size:24px;cursor:pointer;color:var(--ink)}

/* hero */
.hero{position:relative;min-height:100vh;display:flex;align-items:center;padding:130px 0 60px;background:
 radial-gradient(1200px 600px at 85% -10%,rgba(124,58,237,.28),transparent 60%),
 radial-gradient(900px 500px at -10% 30%,rgba(14,165,183,.25),transparent 55%),
 linear-gradient(160deg,#042f2e 0%,#0f766e 45%,#134e4a 75%,#1e1b4b 100%);color:#fff;overflow:hidden}
.hero::after{content:'';position:absolute;inset:0;background-image:radial-gradient(rgba(255,255,255,.08) 1px,transparent 1px);background-size:26px 26px;pointer-events:none;opacity:.5}
.hero-grid{display:grid;grid-template-columns:1.05fr .95fr;gap:30px;align-items:center;position:relative;z-index:2}
.hero h1{font-size:clamp(34px,4.6vw,56px);line-height:1.08;margin:14px 0 16px;font-weight:800}
.hero h1 em{font-style:normal;background:linear-gradient(90deg,#5eead4,#c4b5fd);-webkit-background-clip:text;background-clip:text;color:transparent}
.hero p{font-size:16px;opacity:.85;max-width:520px;margin-bottom:28px}
.hero-cta{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:34px}
.hero-stats{display:flex;gap:26px;flex-wrap:wrap}
.hstat b{display:block;font-size:24px;font-weight:800}
.hstat span{font-size:11.5px;opacity:.75;text-transform:uppercase;letter-spacing:.07em}
.hero-3d{position:relative;height:min(78vh,640px);min-height:420px;border-radius:24px;overflow:hidden;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.16);backdrop-filter:blur(8px);box-shadow:0 30px 80px rgba(0,0,0,.35)}
.hero-3d canvas{display:block;width:100%!important;height:100%!important}
.floor-panel{position:absolute;left:14px;right:14px;bottom:14px;background:rgba(6,40,38,.78);border:1px solid rgba(255,255,255,.18);border-radius:14px;padding:12px 16px;backdrop-filter:blur(10px);max-height:150px;overflow:auto}
.floor-panel .fp-title{font-weight:800;font-size:14px;color:#5eead4;margin-bottom:4px}
.floor-panel .fp-services{display:flex;flex-wrap:wrap;gap:6px}
.floor-panel .fp-services span{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);font-size:11px;padding:3px 10px;border-radius:99px}
.floor-hint{position:absolute;top:14px;left:14px;font-size:11.5px;background:rgba(6,40,38,.7);padding:6px 12px;border-radius:99px;border:1px solid rgba(255,255,255,.18);color:#cbd5e1}

/* services */
.svc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:18px}
.svc{position:relative;border-radius:18px;padding:24px 20px;color:#fff;overflow:hidden;transition:.25s;text-decoration:none;display:block;min-height:150px}
.svc::before{content:'';position:absolute;width:140px;height:140px;border-radius:50%;background:rgba(255,255,255,.14);top:-50px;right:-40px}
.svc::after{content:'';position:absolute;width:90px;height:90px;border-radius:50%;background:rgba(255,255,255,.1);bottom:-40px;left:-30px}
.svc:hover{transform:translateY(-5px);box-shadow:0 18px 40px rgba(15,23,42,.18)}
.svc .ic{font-size:30px;display:block;margin-bottom:12px;position:relative;z-index:1}
.svc h3{font-size:17px;margin-bottom:6px;position:relative;z-index:1}
.svc p{font-size:12.5px;opacity:.85;position:relative;z-index:1}
.svc .go{position:absolute;bottom:16px;right:18px;font-size:18px;opacity:.7;z-index:1}

/* 3d body */
.body-wrap{display:grid;grid-template-columns:1fr 1fr;gap:34px;align-items:center}
.body-stage{position:relative;height:560px;border-radius:22px;overflow:hidden;background:radial-gradient(600px 400px at 50% 30%,#134e4a,#042f2e 75%);border:1px solid #134e4a}
.body-stage canvas{display:block;width:100%!height:100%!important;height:100%!important}
.organism-note{position:absolute;top:14px;left:14px;font-size:11.5px;color:#99f6e4;background:rgba(4,47,46,.7);padding:6px 12px;border-radius:99px}
.organ-card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:26px;box-shadow:0 10px 34px rgba(15,23,42,.07)}
.organ-card .oc-tag{font-size:11px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;color:var(--violet)}
.organ-card h3{font-size:24px;margin:4px 0 10px}
.organ-card p{color:var(--mut);font-size:14px;margin-bottom:14px}
.organ-card .work{background:#f8fafc;border-left:3px solid var(--violet);padding:12px 14px;border-radius:0 10px 10px 0;font-size:13.5px;color:#334155}
.organ-list{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
.organ-list button{border:1px solid var(--line);background:#fff;border-radius:99px;padding:7px 14px;font-size:12.5px;font-weight:600;cursor:pointer;color:#334155;transition:.15s}
.organ-list button:hover,.organ-list button.on{background:var(--violet);color:#fff;border-color:var(--violet)}

/* doctors */
.doc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px}
.doc{background:#fff;border:1px solid var(--line);border-radius:18px;padding:26px 20px;text-align:center;transition:.2s;position:relative;overflow:hidden}
.doc:hover{transform:translateY(-4px);box-shadow:0 16px 38px rgba(15,23,42,.1)}
.doc .av{width:76px;height:76px;border-radius:50%;margin:0 auto 14px;display:grid;place-items:center;font-size:30px;font-weight:800;color:#fff;background:var(--grad);box-shadow:0 8px 20px rgba(15,118,110,.35)}
.doc h3{font-size:17px}
.doc .sp{font-size:12px;font-weight:700;color:var(--teal);text-transform:uppercase;letter-spacing:.06em;margin:3px 0 8px}
.doc .fee{font-size:13px;color:var(--mut);margin-bottom:14px}
.doc .btn{width:100%;justify-content:center}

/* booking */
.book-wrap{display:grid;grid-template-columns:.9fr 1.1fr;gap:34px;align-items:start}
.book-steps{display:flex;gap:8px;margin-bottom:22px;flex-wrap:wrap}
.bstep{flex:1;min-width:90px;text-align:center;font-size:11px;font-weight:700;color:var(--mut);padding:9px 6px;border-radius:11px;background:#f1f5f9;border:1px solid var(--line)}
.bstep.on{background:var(--grad);color:#fff;border-color:transparent}
.bstep.done{background:#ccfbf1;color:var(--teal-d)}
.pick-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px;max-height:280px;overflow:auto;padding:4px}
.pick{border:2px solid var(--line);border-radius:14px;padding:13px 12px;cursor:pointer;text-align:center;transition:.15s;background:#fff}
.pick:hover{border-color:#5eead4;transform:translateY(-2px)}
.pick.on{border-color:var(--teal);background:#f0fdfa;box-shadow:0 6px 16px rgba(15,118,110,.15)}
.pick b{display:block;font-size:13.5px}
.pick span{font-size:11px;color:var(--mut)}
.field{margin-bottom:15px}
.field label{display:block;font-size:12.5px;font-weight:700;color:#334155;margin-bottom:6px}
.field input,.field select,.field textarea{width:100%;padding:12px 14px;border:1.5px solid var(--line);border-radius:11px;font-size:14px;font-family:inherit;background:#fff;transition:.15s}
.field input:focus,.field select:focus,.field textarea:focus{outline:none;border-color:var(--teal);box-shadow:0 0 0 3px rgba(15,118,110,.12)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.book-card{background:#fff;border:1px solid var(--line);border-radius:20px;padding:30px;box-shadow:0 14px 44px rgba(15,23,42,.08)}
.errs{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:11px;padding:12px 16px;font-size:13px;margin-bottom:16px}
.ok-box{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;border-radius:14px;padding:20px;margin-bottom:22px}
.ok-box b{display:block;font-size:16px;margin-bottom:6px}
.nav-btns{display:flex;gap:12px;margin-top:8px}
.hidden{display:none!important}

/* floors directory */
.floor-dir{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px}
.fcard{border:1px solid var(--line);border-radius:15px;padding:18px;background:#fff;cursor:pointer;transition:.2s}
.fcard:hover,.fcard.on{border-color:var(--teal);box-shadow:0 8px 24px rgba(15,118,110,.14);transform:translateY(-2px)}
.fcard .lv{display:inline-block;background:var(--grad);color:#fff;font-size:11px;font-weight:800;padding:3px 12px;border-radius:99px;margin-bottom:8px}
.fcard h4{font-size:15px;margin-bottom:8px}
.fcard ul{list-style:none;display:flex;flex-wrap:wrap;gap:6px}
.fcard li{font-size:11.5px;background:#f1f5f9;color:#475569;padding:3px 10px;border-radius:99px}

/* contact / footer */
.contact-strip{background:var(--grad);color:#fff;border-radius:24px;padding:44px;display:grid;grid-template-columns:1.2fr 1fr;gap:30px;align-items:center}
.contact-strip h2{color:#fff;font-size:clamp(24px,3vw,34px);margin-bottom:10px}
.contact-strip p{opacity:.85;font-size:14.5px;margin-bottom:20px}
.cinfo{display:grid;gap:12px;font-size:14px}
.cinfo div{display:flex;gap:12px;align-items:flex-start}
.cinfo .ci{width:38px;height:38px;border-radius:11px;background:rgba(255,255,255,.15);display:grid;place-items:center;flex-shrink:0}
footer{background:#0b1220;color:#94a3b8;padding:44px 0 26px;font-size:13px}
.foot-grid{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:30px;margin-bottom:30px}
.foot-grid h5{color:#e2e8f0;font-size:13px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:12px}
.foot-grid a{display:block;color:#94a3b8;text-decoration:none;padding:4px 0}
.foot-grid a:hover{color:#5eead4}
.foot-bot{border-top:1px solid #1e293b;padding-top:18px;text-align:center;font-size:12px}

.reveal{opacity:0;transform:translateY(26px);transition:.7s cubic-bezier(.2,.7,.2,1)}
.reveal.in{opacity:1;transform:none}

@media(max-width:960px){
 .hero-grid,.body-wrap,.book-wrap,.contact-strip{grid-template-columns:1fr}
 .hero-3d{height:440px}
 .body-stage{height:480px}
 .foot-grid{grid-template-columns:1fr 1fr}
 .burger{display:block}
 .nav-links{display:none;position:absolute;top:100%;left:0;right:0;background:#fff;flex-direction:column;padding:14px 22px;border-bottom:1px solid var(--line);box-shadow:0 12px 30px rgba(15,23,42,.12)}
 .nav-links.open{display:flex}
 .nav-links a{padding:12px 10px}
 .nav-cta .btn-o{display:none}
}
@media(max-width:560px){.form-grid{grid-template-columns:1fr}.foot-grid{grid-template-columns:1fr}.hero-stats{gap:16px}}
</style>
</head>
<body>
@yield('body')
</body>
</html>
