<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verify Report — {{ \App\Models\Setting::get('hospital.name', 'Hospital') }}</title>
<style>
 *{box-sizing:border-box;margin:0;padding:0}
 body{font-family:system-ui,-apple-system,'Segoe UI',sans-serif;background:#f1f5f9;color:#0f172a;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
 .card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px;max-width:420px;width:100%;box-shadow:0 4px 20px rgba(0,0,0,.07)}
 h1{font-size:19px;color:#0f766e;margin-bottom:6px}
 p{font-size:13px;color:#64748b;line-height:1.5}
 .order{background:#f8fafc;border-radius:8px;padding:10px 14px;font-size:13px;margin:14px 0}
 input{width:100%;padding:13px;text-align:center;font-size:22px;letter-spacing:6px;font-weight:700;border:1.5px solid #cbd5e1;border-radius:10px;margin:14px 0}
 button{width:100%;background:#0f766e;color:#fff;border:0;border-radius:10px;padding:13px;font-size:15px;font-weight:600;cursor:pointer}
 button:hover{background:#115e59}
 .error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:10px}
 .success{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:10px}
 a{color:#0f766e;font-size:13px}
</style>
</head>
<body>
<div class="card">
 <h1>Verify Report Access</h1>
 <p>Enter the 6-digit verification code sent to the patient's registered phone number to view report <b>{{ $order->order_no }}</b>.</p>
 <div class="order">Order: <b>{{ $order->order_no }}</b> · Patient: {{ \App\Services\MedicalServiceTrackingService::maskName($order->patient?->full_name) }}</div>
 @if(session('error'))<div class="error">{{ session('error') }}</div>@endif
 @if(session('dev_otp'))<div class="success">Demo code (SMS simulated): <b style="font-size:18px;letter-spacing:4px">{{ session('dev_otp') }}</b></div>@endif
 <form method="POST" action="{{ route('status.report.verify-otp') }}">
  @csrf
  <input type="text" name="code" required maxlength="6" pattern="\d{6}" placeholder="••••••" inputmode="numeric" autocomplete="one-time-code" autofocus>
  <button type="submit">Verify &amp; View Report</button>
 </form>
 <p style="margin-top:14px;text-align:center"><a href="{{ route('status.index') }}">← Back to status search</a></p>
</div>
</body>
</html>
