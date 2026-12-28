<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Check-in — {{ $patient->patient_no }}</title>
<style>body{font-family:system-ui,sans-serif;max-width:480px;margin:40px auto;padding:0 16px;text-align:center}
.card{border:1px solid #ccc;border-radius:12px;padding:24px}.ok{color:#166534}.bad{color:#991b1b}
button{background:#0e6ba8;color:#fff;border:0;border-radius:8px;padding:12px 24px;font-size:16px;cursor:pointer}
</style></head><body>
<div class="card">
 <h2>OPD Check-in</h2>
 <p><b>{{ $patient->full_name }}</b><br><span style="color:#666">UHID {{ $patient->patient_no }}</span></p>
 @if(session('success'))<p class="ok">{{ session('success') }}</p>@endif
 @if(session('error'))<p class="bad">{{ session('error') }}</p>@endif
 @if($token)
 <p>Token <b style="font-size:22px">{{ $token->token_no }}</b><br>Dr. {{ $token->doctor->name ?? '—' }} · {{ $token->status }}</p>
 @else
 <p class="bad">No OPD token found for today.</p>
 @endif
 <form method="POST" action="{{ route('portal.checkin', $patient->patient_no) }}">@csrf
 <button>{{ $token ? 'Confirm Check-in' : 'Retry Check-in' }}</button></form>
 <p style="color:#999;font-size:12px;margin-top:16px">Reception staff: scan the patient's portal QR code to land here.</p>
</div></body></html>
