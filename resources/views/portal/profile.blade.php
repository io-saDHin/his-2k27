@extends('portal.layout')
@section('title','Profile & Family')
@section('content')
<h1 class="pg">Profile &amp; Family</h1>
@if(session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
@if($errors->any())<div class="errs">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

<div class="card" style="max-width:560px">
 <h3>Account</h3>
 <form method="POST" action="{{ route('portal.profile.update') }}">@csrf @method('PUT')
  <label>Name</label><input name="name" value="{{ old('name', $user->name) }}" required>
  <label>Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}">
  <label>Phone</label><input name="phone" value="{{ old('phone', $user->phone) }}">
  <label>New Password (leave blank to keep)</label><input type="password" name="password">
  <label>Confirm Password</label><input type="password" name="password_confirmation">
  <button class="btn">Save</button>
 </form>
</div>

<div class="card" style="max-width:560px">
 <h3>Primary Patient Record</h3>
 <p><b>{{ $user->primaryPatient->full_name }}</b> · UHID {{ $user->primaryPatient->patient_no }} · {{ $user->primaryPatient->gender }} · DOB {{ \Carbon\Carbon::parse($user->primaryPatient->dob)->format('d M Y') }}</p>
 <p class="muted">{{ $user->primaryPatient->phone }} · {{ $user->primaryPatient->address }}</p>
</div>

<div class="card" style="max-width:560px">
 <h3>Family Members</h3>
 <p class="muted">Link other patients' UHIDs (e.g. children, spouse) to view their records and book for them.</p>
 <table><tr><th>Name</th><th>UHID</th><th>Relation</th><th></th></tr>
 @forelse($user->patients as $m)
 <tr><td>{{ $m->full_name }}</td><td>{{ $m->patient_no }}</td><td>{{ $m->pivot->relation }}</td>
  <td><form method="POST" action="{{ route('portal.family.remove', $m) }}" onsubmit="return confirm('Unlink this member?')">@csrf @method('DELETE')<button class="btn sm danger">Remove</button></form></td></tr>
 @empty<tr><td colspan="4" class="muted">No family members linked.</td></tr>@endforelse
 </table>
 <form method="POST" action="{{ route('portal.family.add') }}" class="row" style="margin-top:10px">@csrf
  <input name="patient_no" placeholder="UHID e.g. PAT-0002" required style="max-width:180px">
  <select name="relation" style="max-width:140px">
   <option value="spouse">Spouse</option><option value="child">Child</option><option value="parent">Parent</option><option value="sibling">Sibling</option><option value="other">Other</option>
  </select>
  <button class="btn sm">Link Member</button>
 </form>
</div>
@endsection
