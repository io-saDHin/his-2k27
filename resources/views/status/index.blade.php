<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Medical Services Status — {{ \App\Models\Setting::get('hospital.name', 'Hospital') }}</title>
<style>
 *{box-sizing:border-box;margin:0;padding:0}
 body{font-family:system-ui,-apple-system,'Segoe UI',sans-serif;background:#f1f5f9;color:#0f172a;min-height:100vh}
 .wrap{max-width:860px;margin:0 auto;padding:20px 16px 60px}
 .hero{background:linear-gradient(135deg,#0f766e,#115e59);color:#fff;border-radius:14px;padding:26px 22px;margin-bottom:18px}
 .hero h1{font-size:22px;margin-bottom:6px}
 .hero p{opacity:.85;font-size:13px;line-height:1.5}
 .card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px;margin-bottom:14px;box-shadow:0 1px 3px rgba(0,0,0,.05)}
 label{font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:6px}
 .searchrow{display:flex;gap:8px}
 input[type=text]{flex:1;padding:12px 14px;border:1.5px solid #cbd5e1;border-radius:10px;font-size:15px;min-width:0}
 input[type=text]:focus{outline:none;border-color:#0f766e}
 button,.btn{background:#0f766e;color:#fff;border:0;border-radius:10px;padding:12px 20px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
 button:hover,.btn:hover{background:#115e59}
 .btn-outline{background:#fff;color:#0f766e;border:1.5px solid #0f766e}
 .btn-sm{padding:7px 14px;font-size:12px;border-radius:8px}
 .error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:12px 14px;border-radius:10px;font-size:13px;margin-bottom:14px}
 .success{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;padding:12px 14px;border-radius:10px;font-size:13px;margin-bottom:14px}
 .svc{border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:12px}
 .svc-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;margin-bottom:10px}
 .svc-title{font-weight:700;font-size:15px}
 .svc-meta{font-size:12px;color:#64748b;margin-top:3px}
 .badge{display:inline-block;padding:4px 12px;border-radius:99px;font-size:12px;font-weight:700;color:#fff;white-space:nowrap}
 .badge.exc{background:#dc2626}.badge.ok{background:#16a34a}.badge.info{background:#2563eb}.badge.warn{background:#d97706}.badge.mut{background:#64748b}
 /* timeline */
 .tl{margin-top:14px;border-left:3px solid #e2e8f0;padding-left:0;list-style:none}
 .tl li{position:relative;padding:7px 0 7px 22px;font-size:13px}
 .tl li::before{content:'';position:absolute;left:-8px;top:11px;width:13px;height:13px;border-radius:50%;background:#e2e8f0;border:2.5px solid #fff;box-shadow:0 0 0 2px #e2e8f0}
 .tl li.done::before{background:#16a34a;box-shadow:0 0 0 2px #16a34a}
 .tl li.current::before{background:#2563eb;box-shadow:0 0 0 2px #2563eb;animation:pulse 1.4s infinite}
 .tl li.done .tl-name{color:#334155}.tl li.current .tl-name{font-weight:700;color:#1d4ed8}
 .tl li.pending{color:#94a3b8}.tl li.pending .tl-name{color:#94a3b8}
 .tl-time{font-size:11px;color:#94a3b8}
 @keyframes pulse{0%,100%{box-shadow:0 0 0 2px #2563eb}50%{box-shadow:0 0 0 5px rgba(37,99,235,.35)}}
 .otpbox{display:none;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:16px;margin-top:12px}
 .otpbox.show{display:block}
 .otprow{display:flex;gap:8px;margin-top:10px}
 .otprow input{max-width:160px;text-align:center;letter-spacing:4px;font-size:18px;font-weight:700}
 .muted{color:#64748b;font-size:12px}
 .patient-line{font-size:13px;color:#334155;margin-bottom:14px}
 .patient-line b{color:#0f172a}
 @media(max-width:560px){.searchrow{flex-direction:column}.hero h1{font-size:19px}.svc-head{flex-direction:column}}
</style>
</head>
<body>
<div class="wrap">
 <div class="hero">
  <h1>Medical Services Status</h1>
  <p>Track your medical services, laboratory tests, and reports using your identification details.</p>
 </div>

 @if(session('error'))<div class="error">{{ session('error') }}</div>@endif
 @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
 @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
 @if(isset($result) && $result['error'])<div class="error">{{ $result['error'] }}</div>@endif

 <div class="card">
  <form method="POST" action="{{ route('status.search') }}">
   @csrf
   <label for="identifier">Enter MR No / Sample ID / Money Receipt No</label>
   <div class="searchrow">
    <input type="text" id="identifier" name="identifier" required minlength="3" maxlength="60"
      pattern="[A-Za-z0-9\-]+" placeholder="Enter MR No / Sample ID / Money Receipt No"
      value="{{ old('identifier', $identifier ?? '') }}" autocomplete="off">
    <button type="submit">Check Status</button>
   </div>
   <p class="muted" style="margin-top:8px">One identifier per search — e.g. PAT-0001, LAB-0001 or RCP-0001.</p>
  </form>
 </div>

 @isset($result) @if(!empty($result['cards']))
  @php $first = $result['cards'][0]; $patient = $first['_patient'] ?? null; @endphp
  <div class="card">
   <h3 style="font-size:15px;margin-bottom:4px">Search Results</h3>
   <p class="patient-line">
    Patient: <b>{{ \App\Services\MedicalServiceTrackingService::maskName($patient?->full_name) }}</b>
    @if($patient) · MR No: <b>{{ \App\Services\MedicalServiceTrackingService::maskNo($patient->patient_no) }}</b>@endif
    · Registered: <b>{{ $patient?->created_at?->format('d M Y') ?? '—' }}</b>
   </p>

   @foreach($result['cards'] as $c)
   <div class="svc">
    <div class="svc-head">
     <div>
      <div class="svc-title">{{ $c['title'] }}</div>
      <div class="svc-meta">{{ $c['masked_ref'] }} · {{ $c['date'] ?? '—' }}@if($c['detail']) · {{ $c['detail'] }}@endif</div>
     </div>
     <span class="badge {{ $c['exception'] ?? false ? 'exc' : (str_contains($c['status_code'],'delivered')||str_contains($c['status_code'],'paid')||str_contains($c['status_code'],'completed') ? 'ok' : (str_contains($c['status_code'],'pending')||str_contains($c['status_code'],'processing') ? 'info' : 'warn')) }}">{{ $c['status_label'] }}</span>
    </div>

    @if($c['timeline'])
    <ul class="tl">
     @foreach($c['timeline'] as $s)
     <li class="{{ $s['state'] }}">
      <span class="tl-name">{{ $s['name'] }}</span>
      @if($s['at'])<span class="tl-time"> — {{ \Carbon\Carbon::parse($s['at'])->format('d M Y h:i A') }}</span>@endif
     </li>
     @endforeach
    </ul>
    @endif

    @if($c['report'])
    <div style="margin-top:12px">
     <form method="POST" action="{{ route('status.report.request-otp') }}" style="display:inline">
      @csrf
      <input type="hidden" name="order_id" value="{{ $c['_order']->id }}">
      <button type="submit" class="btn btn-sm">View Report (OTP verification)</button>
     </form>
     <span class="muted" style="margin-left:8px;font-size:11px">Identity verified by phone OTP before download</span>
    </div>
    @endif
   </div>
   @endforeach
  </div>
 @endif @endif

 <p class="muted" style="text-align:center;margin-top:18px">
  For report downloads, identity is verified by OTP sent to the registered phone number.
  Clinical results are never shown without verification.
 </p>
</div>
</body>
</html>
