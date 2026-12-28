@extends('layouts.app')
@section('title', 'System Health')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
  <h2 style="margin:0">System Health</h2>
  <a class="btn" href="{{ route('admin.dashboard') }}">← Admin</a>
</div>

<div class="stat-grid" style="margin-bottom:20px">
  <div class="stat-card"><div class="stat-num">{{ $cpu !== null ? $cpu.'%' : '—' }}</div><div class="stat-label">CPU</div></div>
  <div class="stat-card"><div class="stat-num">{{ $mem['total'] ? round(($mem['total']-$mem['available'])/$mem['total']*100).'%' : '—' }}</div><div class="stat-label">RAM used</div></div>
  <div class="stat-card"><div class="stat-num">{{ $diskTotal ? round(($diskTotal-$diskFree)/$diskTotal*100).'%' : '—' }}</div><div class="stat-label">Disk used</div></div>
  <div class="stat-card"><div class="stat-num">{{ $sessions }}</div><div class="stat-label">Active sessions</div></div>
  <div class="stat-card"><div class="stat-num">{{ $reqToday }}</div><div class="stat-label">Requests today</div></div>
  <div class="stat-card"><div class="stat-num">{{ $avgMs ? round($avgMs).'ms' : '—' }}</div><div class="stat-label">Avg response (1h)</div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px" class="health-grid">
  <div class="card">
    <h3>Slow Requests (&gt;1s, last 20)</h3>
    <div class="table-wrap"><table>
      <thead><tr><th>Time</th><th>Method</th><th>Path</th><th>ms</th></tr></thead>
      <tbody>
      @forelse($slowQueries as $m)
      <tr><td class="muted">{{ $m->created_at->format('d M H:i:s') }}</td><td>{{ $m->method }}</td><td>{{ $m->path }}</td><td><span class="badge red">{{ $m->ms }}ms</span></td></tr>
      @empty
      <tr><td colspan="4" class="muted" style="text-align:center;padding:16px">No slow requests recorded.</td></tr>
      @endforelse
      </tbody></table></div>
  </div>
  <div class="card">
    <h3>Error Log (last 30)</h3>
    <div style="max-height:400px;overflow:auto;background:#0f172a;color:#94a3b8;padding:12px;border-radius:8px;font-family:monospace;font-size:11px;white-space:pre-wrap">
      @forelse(array_reverse($errorLines) as $line){{ \Illuminate\Support\Str::limit($line, 300) }}
      @empty<span class="muted">No recent errors.</span>@endforelse
    </div>
  </div>
</div>
@endsection
