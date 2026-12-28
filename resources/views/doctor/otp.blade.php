@extends('doctor.layout')
@section('title','Verify OTP')
@section('content')
<div class="center">
 <div class="card">
  <h3 style="text-align:center;font-size:18px">Enter Verification Code</h3>
  <p class="muted" style="text-align:center;margin-bottom:14px">Sent to the phone for license <b>{{ $licenseNo }}</b></p>
  @if(session('dev_otp'))<div class="flash ok">Demo OTP: <b>{{ session('dev_otp') }}</b></div>@endif
  @if(session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="errs">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('doctor.otp.post') }}">@csrf
   <input type="hidden" name="license_no" value="{{ $licenseNo }}">
   <label>6-digit code</label><input name="otp" inputmode="numeric" maxlength="6" required autofocus style="text-align:center;font-size:22px;letter-spacing:6px">
   <button class="btn" style="width:100%">Verify &amp; Login</button>
  </form>
  <form method="POST" action="{{ route('doctor.otp.resend') }}" style="margin-top:10px">@csrf
   <input type="hidden" name="license_no" value="{{ $licenseNo }}">
   <button class="btn sec" style="width:100%">Resend Code</button>
  </form>
 </div>
</div>
@endsection
