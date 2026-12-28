@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
<div class="card">
    <h3 style="margin-bottom:14px">Audit Trail (read-only)</h3>
    <table>
        <thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>Record</th><th>Old → New</th><th>IP</th></tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td class="muted">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                <td>{{ $log->user->name ?? 'system' }}</td>
                <td>{{ Str::headline($log->module) }}</td>
                <td><span class="badge {{ $log->action === 'delete' ? 'red' : ($log->action === 'create' ? 'green' : 'blue') }}">{{ $log->action }}</span></td>
                <td>#{{ $log->record_id }}</td>
                <td class="muted" style="max-width:300px;overflow:hidden;text-overflow:ellipsis">
                    @if($log->old_values)<code style="font-size:10px">{{ Str::limit(json_encode($log->old_values), 80) }}</code>@endif
                    @if($log->new_values)<code style="font-size:10px">{{ Str::limit(json_encode($log->new_values), 80) }}</code>@endif
                </td>
                <td class="muted">{{ $log->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">No audit entries yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination">{{ $logs->links() }}</div>
</div>
@endsection
