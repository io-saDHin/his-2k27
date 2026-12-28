@extends('doctor.layout')
@section('title','Profile')
@section('content')
<div class="row"><h1 class="pg" style="margin:0">My Profile</h1></div>
<div class="card" style="max-width:560px">
 @if(session('saved'))<div class="flash ok">{{ session('saved') }}</div>@endif
 @if($errors->any())<div class="errs">{{ $errors->first() }}</div>@endif
 <form method="POST" action="{{ route('doctor.profile.update') }}">@csrf @method('PUT')
  <label>Name</label><input name="name" value="{{ old('name',$account->name) }}" required>
  <div class="row">
   <div style="flex:1"><label>Email</label><input name="email" type="email" value="{{ old('email',$account->email) }}"></div>
   <div style="flex:1"><label>Phone</label><input name="phone" value="{{ old('phone',$account->phone) }}"></div>
  </div>
  @if($doctor)
   <div class="muted" style="font-size:13px;margin-bottom:10px">
    Department: {{ $doctor->department->name ?? '—' }} · License: {{ $doctor->license_no ?? '—' }} · {{ $doctor->specialization ?? '' }}
   </div>
  @endif
  <label>New Password <span class="muted">(leave blank to keep)</span></label><input type="password" name="password">
  <label>Confirm Password</label><input type="password" name="password_confirmation">
  <button class="btn">Save</button>
 </form>
</div>
@endsection
