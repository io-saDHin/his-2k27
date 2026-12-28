@extends('layouts.app')
@section('title', 'Security Settings')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
  <h2 style="margin:0">Security Settings</h2>
  <a class="btn" href="{{ route('admin.dashboard') }}">← Admin</a>
</div>
@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif

<div class="card" style="margin-bottom:16px">
  <h3>Password &amp; Session Policy</h3>
  <form method="POST" action="{{ route('admin.security.save') }}">
    @csrf
    <div class="form-grid">
      <div><label>Min password length</label><input type="number" name="sec[min_password_length]" value="{{ $s('min_password_length',8) }}" min="6" max="32"></div>
      <div><label>Password expiry (days, 0=never)</label><input type="number" name="sec[password_expiry_days]" value="{{ $s('password_expiry_days',0) }}" min="0"></div>
      <div><label>Max failed attempts</label><input type="number" name="sec[max_failed_attempts]" value="{{ $s('max_failed_attempts',5) }}" min="1" max="20"></div>
      <div><label>Lockout (minutes)</label><input type="number" name="sec[lockout_minutes]" value="{{ $s('lockout_minutes',15) }}" min="1"></div>
      <div><label>Session timeout (minutes, 0=never)</label><input type="number" name="sec[session_timeout_minutes]" value="{{ $s('session_timeout_minutes',120) }}" min="0"></div>
      <div><label>Admin IP whitelist (comma-sep, blank=all)</label><input type="text" name="sec[ip_whitelist]" value="{{ $s('ip_whitelist','') }}" placeholder="127.0.0.1, 192.168.1.0/24"></div>
    </div>
    <h4 style="margin:14px 0 8px">Complexity requirements</h4>
    <div class="form-grid">
      @foreach(['require_upper'=>'Uppercase letter','require_lower'=>'Lowercase letter','require_number'=>'Number','require_symbol'=>'Symbol'] as $k=>$lbl)
      <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="sec[{{ $k }}]" value="1" {{ $s($k,'0')==='1' ? 'checked' : '' }}> {{ $lbl }}</label>
      @endforeach
    </div>
    <button class="btn primary" style="margin-top:14px">Save Security Settings</button>
  </form>
</div>

<div class="card">
  <h3>Recent Login Attempts</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>Time</th><th>Email</th><th>IP</th><th>Result</th></tr></thead>
    <tbody>
    @forelse($attempts as $a)
    <tr><td class="muted">{{ $a->created_at->format('d M H:i:s') }}</td><td>{{ $a->email }}</td><td>{{ $a->ip }}</td>
      <td><span class="badge {{ $a->success ? 'green' : 'red' }}">{{ $a->success ? 'success' : 'failed' }}</span></td></tr>
    @empty
    <tr><td colspan="4" class="muted" style="text-align:center;padding:16px">No attempts logged yet.</td></tr>
    @endforelse
    </tbody></table></div>
</div>
@endsection
