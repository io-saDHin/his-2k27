@extends('portal.layout')
@section('title','Register')
@section('content')
<div class="center">
 <div class="card">
  <h3 style="text-align:center;font-size:18px">Create Portal Account</h3>
  <p class="muted" style="text-align:center;margin-bottom:14px">Register with your UHID — an OTP will be sent to your phone.</p>
  @if($errors->any())<div class="errs">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <form method="POST" action="{{ route('portal.register.post') }}">@csrf
   <label>UHID (Patient ID)</label><input name="patient_no" value="{{ old('patient_no') }}" required>
   <label>Full Name</label><input name="name" value="{{ old('name') }}" required>
   <label>Email</label><input type="email" name="email" value="{{ old('email') }}" required>
   <label>Mobile Number</label><input name="phone" value="{{ old('phone') }}" required>
   <label>Password</label><input type="password" name="password" required>
   <label>Confirm Password</label><input type="password" name="password_confirmation" required>
   <button class="btn" style="width:100%">Register &amp; Send OTP</button>
  </form>
  <p class="muted" style="text-align:center;margin-top:12px"><a href="{{ route('portal.login') }}">Back to login</a></p>
 </div>
</div>
@endsection
