@extends('layouts.app')
@section('title', 'User Management')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
  <h2 style="margin:0">User Management</h2>
  <a class="btn" href="{{ route('admin.roles') }}">Manage Roles</a>
</div>
@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif

<div class="card" style="margin-bottom:16px">
  <h3>Create User</h3>
  <form method="POST" action="{{ route('admin.users.store') }}" class="form-grid">
    @csrf
    <div><label>Name *</label><input type="text" name="name" required></div>
    <div><label>Email *</label><input type="email" name="email" required></div>
    <div><label>Temporary Password *</label><input type="password" name="password" required minlength="8"></div>
    <div><label>Role</label><select name="role_id"><option value="">— none —</option>
      @foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
    <div style="align-self:end"><button class="btn primary">Create (forces reset)</button></div>
  </form>
</div>

<div class="card">
  <h3>Users ({{ $users->count() }})</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>2FA</th><th>Status</th><th>Last password change</th><th>Actions</th></tr></thead>
    <tbody>
    @foreach($users as $u)
    <tr>
      <td><strong>{{ $u->name }}</strong></td>
      <td>{{ $u->email }}</td>
      <td>{{ $u->role->name ?? '—' }}</td>
      <td>{!! $u->two_factor_enabled ? '<span class="badge green">ON</span>' : '<span class="badge gray">off</span>' !!}</td>
      <td>
        {!! $u->is_active ? '<span class="badge green">active</span>' : '<span class="badge red">inactive</span>' !!}
        @if($u->must_reset_password)<span class="badge amber">reset pending</span>@endif
        @if($u->locked_until?->isFuture())<span class="badge red">locked</span>@endif
      </td>
      <td class="muted">{{ $u->password_changed_at?->format('d M Y') ?? '—' }}</td>
      <td style="white-space:nowrap">
        <form method="POST" action="{{ route('admin.users.toggle', $u) }}" style="display:inline">@csrf
          <button class="btn small {{ $u->is_active ? 'danger' : 'primary' }}">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button>
        </form>
        <form method="POST" action="{{ route('admin.users.reset', $u) }}" style="display:inline">@csrf
          <button class="btn small">Force Reset</button>
        </form>
        <details style="display:inline"><summary class="btn small" style="display:inline-block;cursor:pointer">Edit</summary>
          <form method="POST" action="{{ route('admin.users.update', $u) }}" class="form-grid" style="position:absolute;background:var(--card);border:1px solid var(--border);padding:12px;border-radius:8px;z-index:20;min-width:280px">
            @csrf @method('PUT')
            <div><label>Name</label><input type="text" name="name" value="{{ $u->name }}" required></div>
            <div><label>Email</label><input type="email" name="email" value="{{ $u->email }}" required></div>
            <div><label>Role</label><select name="role_id"><option value="">— none —</option>
              @foreach($roles as $r)<option value="{{ $r->id }}" {{ $u->role_id === $r->id ? 'selected' : '' }}>{{ $r->name }}</option>@endforeach</select></div>
            <div><label>New password (blank = keep)</label><input type="password" name="password" minlength="8"></div>
            <label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_active" value="1" {{ $u->is_active ? 'checked' : '' }}> Active</label>
            <label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="two_factor_enabled" value="1" {{ $u->two_factor_enabled ? 'checked' : '' }}> 2FA OTP</label>
            <div><button class="btn small primary">Save</button></div>
          </form>
        </details>
      </td>
    </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
@endsection
