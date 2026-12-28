@extends('doctor.layout')
@section('title','Doctor Login')
@section('content')
<div class="center">
 <div class="card">
  <h3 style="text-align:center;font-size:18px">Doctor Portal Login</h3>
  <p class="muted" style="text-align:center;margin-bottom:14px">Use your medical license number</p>
  @if(session('dev_otp'))<div class="flash ok">Demo OTP: <b>{{ session('dev_otp') }}</b></div>@endif
  @if($errors->any())<div class="errs">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('doctor.login.post') }}">@csrf
   <label>License No.</label><input name="license_no" value="{{ old('license_no') }}" required autofocus>
   <label>Password <span class="muted">(blank = OTP login)</span></label><input type="password" name="password">
   <button class="btn" style="width:100%">Login</button>
  </form>
 </div>
</div>
@endsection
