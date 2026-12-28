@extends('layouts.app')
@section('title', 'Audit Trail')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
  <h2 style="margin:0">Audit Trail <span class="badge gray">read-only</span></h2>
  <a class="btn" href="{{ route('admin.dashboard') }}">← Admin</a>
</div>

<div class="card" style="margin-bottom:16px">
  <form method="GET" class="form-grid">
    <div><label>User</label><select name="user_id"><option value="">All</option>
      @foreach($users as $u)<option value="{{ $u->id }}" {{ ($filters['user_id'] ?? '') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select></div>
    <div><label>Module</label><select name="module"><option value="">All</option>
      @foreach($modules as $m)<option value="{{ $m }}" {{ ($filters['module'] ?? '') === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select></div>
    <div><label>Action</label><select name="action"><option value="">All</option>
      @foreach(['create','update','delete','activate','deactivate','restore','login'] as $a)<option {{ ($filters['action'] ?? '') === $a ? 'selected' : '' }}>{{ $a }}</option>@endforeach</select></div>
    <div><label>From</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
    <div><label>To</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
    <div><label>Search</label><input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="values…"></div>
    <div style="align-self:end"><button class="btn primary">Filter</button>
      <a class="btn" href="{{ route('admin.audit') }}">Reset</a></div>
  </form>
</div>

<div class="card">
  <div class="table-wrap"><table>
    <thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>Record</th><th>Old → New</th><th>IP</th></tr></thead>
    <tbody>
    @forelse($logs as $l)
    <tr>
      <td class="muted" style="white-space:nowrap">{{ $l->created_at->format('d M H:i:s') }}</td>
      <td>{{ $l->user->name ?? 'system' }}</td>
      <td><span class="badge blue">{{ $l->module }}</span></td>
      <td><span class="badge {{ $l->action === 'delete' ? 'red' : ($l->action === 'create' ? 'green' : 'amber') }}">{{ $l->action }}</span></td>
      <td class="muted">#{{ $l->record_id ?? '—' }}</td>
      <td class="muted" style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px">
        @if($l->old_values){{ \Illuminate\Support\Str::limit(json_encode($l->old_values), 80) }} → @endif
        {{ \Illuminate\Support\Str::limit(json_encode($l->new_values), 80) }}</td>
      <td class="muted">{{ $l->ip }}</td>
    </tr>
    @empty
    <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">No audit records.</td></tr>
    @endforelse
    </tbody></table></div>
  {{ $logs->links() }}
</div>
@endsection
