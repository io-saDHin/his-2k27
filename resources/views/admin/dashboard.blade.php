@extends('layouts.app')
@section('title', 'System Administration')
@section('content')
<h2 style="margin-top:0">System Administration</h2>
<div class="stat-grid" style="margin-bottom:20px">
  <div class="stat-card"><div class="stat-num">{{ $users }}</div><div class="stat-label">Users ({{ $activeUsers }} active)</div></div>
  <div class="stat-card"><div class="stat-num">{{ $roles }}</div><div class="stat-label">Roles</div></div>
  <div class="stat-card"><div class="stat-num">{{ $auditToday }}</div><div class="stat-label">Audit Events Today</div></div>
  <div class="stat-card"><div class="stat-num" style="color:#dc2626">{{ $failedLogins }}</div><div class="stat-label">Failed Logins Today</div></div>
  <div class="stat-card"><div class="stat-num">{{ $sessions }}</div><div class="stat-label">Active Sessions</div></div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;margin-bottom:20px">
  @foreach([
    ['admin.users','Users & Roles','Manage accounts, roles, permissions'],
    ['admin.security','Security','Password policy, 2FA, lockout, IP whitelist'],
    ['admin.audit','Audit Trail','Immutable action log'],
    ['admin.backups','Backups','Database backup & restore'],
    ['admin.settings','Settings','Hospital profile, branches, gateways'],
    ['admin.health','System Health','Server, sessions, slow queries'],
  ] as [$route,$name,$desc])
  <a href="{{ route($route) }}" class="card" style="text-decoration:none;color:inherit">
    <h3 style="margin:0 0 6px">{{ $name }}</h3>
    <div class="muted" style="font-size:13px">{{ $desc }}</div>
  </a>
  @endforeach
</div>

<div class="card">
  <h3>Recent Backups</h3>
  <table><tbody>
  @forelse($backups as $b)
    <tr><td>{{ $b->filename }}</td><td>{{ round($b->size_bytes/1048576,2) }} MB</td><td><span class="badge {{ $b->type==='manual'?'blue':'green' }}">{{ $b->type }}</span></td><td class="muted">{{ $b->created_at->format('d M H:i') }}</td></tr>
  @empty
    <tr><td class="muted">No backups yet — create one under Backups.</td></tr>
  @endforelse
  </tbody></table>
</div>
@endsection
