@extends('layouts.app')
@section('title', 'Backups & Recovery')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
  <h2 style="margin:0">Backup &amp; Recovery</h2>
  <a class="btn" href="{{ route('admin.dashboard') }}">← Admin</a>
</div>
@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif

<div class="card" style="margin-bottom:16px">
  <h3>Manual Backup</h3>
  <p class="muted" style="font-size:13px">Creates a consistent SQLite snapshot in <code>storage/app/backups/</code>. For daily automatic backups run <code>php artisan his:backup --type=scheduled</code> from cron (or schedule it). Cloud upload (S3/GDrive) is configured via backup settings — credentials required.</p>
  <form method="POST" action="{{ route('admin.backups.run') }}">@csrf
    <button class="btn primary">⬇ Create Backup Now</button>
  </form>
</div>

<div class="card">
  <h3>Backup History ({{ $backups->count() }})</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>File</th><th>Size</th><th>Type</th><th>Status</th><th>By</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
    @forelse($backups as $b)
    <tr>
      <td>{{ $b->filename }}</td>
      <td>{{ round($b->size_bytes/1048576,2) }} MB</td>
      <td><span class="badge {{ $b->type==='manual'?'blue':'green' }}">{{ $b->type }}</span></td>
      <td><span class="badge {{ $b->status==='ok'?'green':'red' }}">{{ $b->status }}</span></td>
      <td class="muted">{{ $b->creator->name ?? '—' }}</td>
      <td class="muted">{{ $b->created_at->format('d M Y H:i') }}</td>
      <td style="white-space:nowrap">
        <a class="btn small" href="{{ route('admin.backups.download', $b) }}">Download</a>
        <form method="POST" action="{{ route('admin.backups.restore', $b) }}" style="display:inline"
              onsubmit="return confirm('Restore {{ $b->filename }}? Current DB will be backed up first.')">@csrf
          <button class="btn small danger">Restore</button>
        </form>
      </td>
    </tr>
    @empty
    <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">No backups yet.</td></tr>
    @endforelse
    </tbody></table></div>
</div>
@endsection
