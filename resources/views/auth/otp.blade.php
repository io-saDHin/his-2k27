@extends('layouts.app')
@section('title', 'Two-Factor Verification')
@section('content')
<div class="card" style="max-width:420px;margin:60px auto">
  <h2 style="margin-top:0">Two-Factor Authentication</h2>
  <p class="muted">An OTP was sent to your registered contact. Enter the 6-digit code.</p>
  @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('login.otp.verify') }}">
    @csrf
    <label>OTP Code</label>
    <input type="text" name="code" required maxlength="6" pattern="\d{6}" inputmode="numeric" autocomplete="one-time-code" style="font-size:24px;letter-spacing:8px;text-align:center">
    <button class="btn primary" style="width:100%;margin-top:14px">Verify &amp; Login</button>
  </form>
</div>
@endsection
