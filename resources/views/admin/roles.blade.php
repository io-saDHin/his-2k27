@extends('layouts.app')
@section('title', 'Roles & Permissions')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
  <h2 style="margin:0">Roles &amp; Permission Matrix</h2>
  <a class="btn" href="{{ route('admin.users') }}">← Users</a>
</div>
@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif

<div class="card" style="margin-bottom:16px">
  <h3>New Role</h3>
  <form method="POST" action="{{ route('admin.roles.store') }}" class="form-grid">
    @csrf
    <div><label>Name *</label><input type="text" name="name" required placeholder="e.g. Ward Nurse"></div>
    <div><label>Description</label><input type="text" name="description"></div>
    <div style="align-self:end"><button class="btn primary">Create Role</button></div>
  </form>
</div>

@foreach($roles as $role)
<div class="card" style="margin-bottom:16px">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
    <h3 style="margin:0">{{ $role->name }}
      @if($role->is_system)<span class="badge blue">system</span>@endif
      <span class="muted" style="font-weight:400;font-size:12px">({{ $role->users_count }} user{{ $role->users_count === 1 ? '' : 's' }})</span></h3>
    @unless($role->is_system)
    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete role?')">@csrf @method('DELETE')
      <button class="btn small danger">Delete</button>
    </form>
    @endunless
  </div>
  @if($role->description)<div class="muted" style="font-size:13px">{{ $role->description }}</div>@endif

  <form method="POST" action="{{ route('admin.roles.update', $role) }}" style="margin-top:10px">
    @csrf @method('PUT')
    <div class="table-wrap" style="max-height:340px;overflow:auto">
    <table>
      <thead><tr><th>Module</th>@foreach($actions as $a)<th style="text-align:center">{{ ucfirst($a) }}</th>@endforeach</tr></thead>
      <tbody>
      @foreach($modules as $key => $m)
        @php $perms = $role->permissions[$key] ?? []; @endphp
        <tr>
          <td>{{ $m['name'] }} <span class="muted" style="font-size:10px">{{ $key }}</span></td>
          @foreach($actions as $a)
          <td style="text-align:center"><input type="checkbox" name="perms[{{ $key }}][]" value="{{ $a }}" {{ in_array($a, $perms) ? 'checked' : '' }}></td>
          @endforeach
        </tr>
      @endforeach
      </tbody>
    </table>
    </div>
    <div style="margin-top:10px;display:flex;gap:8px;align-items:center">
      <input type="text" name="name" value="{{ $role->name }}" style="max-width:200px" {{ $role->is_system ? 'readonly' : '' }}>
      <input type="text" name="description" value="{{ $role->description }}" placeholder="description" style="max-width:280px">
      <button class="btn small primary">Save Permissions</button>
    </div>
  </form>
</div>
@endforeach
@endsection
