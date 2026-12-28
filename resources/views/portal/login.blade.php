@extends('portal.layout')
@section('title','Login')
@section('content')
<div class="center">
 <div class="card">
  <h3 style="text-align:center;font-size:18px">Patient Portal Login</h3>
  <p class="muted" style="text-align:center;margin-bottom:14px">Use your UHID (e.g. PAT-0001)</p>
  @if(session('dev_otp'))<div class="flash ok">Demo OTP: <b>{{ session('dev_otp') }}</b> (shown because SMS gateway is simulated)</div>@endif
  @if($errors->any())<div class="errs">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('portal.login.post') }}">@csrf
   <label>UHID</label><input name="patient_no" value="{{ old('patient_no') }}" required autofocus>
   <label>Password <span class="muted">(leave blank for OTP login)</span></label><input type="password" name="password">
   <button class="btn" style="width:100%">Login</button>
  </form>
  <p class="muted" style="text-align:center;margin-top:12px">No account? <a href="{{ route('portal.register') }}">Register with UHID</a></p>
 </div>
</div>
@endsection
