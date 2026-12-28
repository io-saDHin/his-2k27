@extends('layouts.app')
@section('title', $m['name'])
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#334155,#1e293b);border:none">
    <div>
        <h2 style="margin:0;color:#fff">{{ $m['name'] }}</h2>
        <div style="color:rgba(255,255,255,.8);font-size:13px;margin-top:4px">{{ $records->total() }} record(s) · {{ now()->format('d M Y') }}</div>
    </div>
    <a class="btn" style="background:#fff;color:#1e293b" href="{{ route('his.create', $module) }}">+ New {{ Str::singular($m['name']) }}</a>
</div>
<div class="card">
    <form method="GET" action="{{ route('his.index', $module) }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end;margin-bottom:14px;padding:12px;background:var(--thead);border-radius:8px">
        <div class="field" style="min-width:180px">
            <label>Search</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search text...">
        </div>
        @foreach($m['fields'] as $fname => $fdef)
            @if(($fdef['type'] ?? '') === 'relation' && count($filterOptions[$fname] ?? []) > 0 && count($filterOptions[$fname]) <= 60)
                <div class="field" style="min-width:150px">
                    <label>{{ Str::headline($fname) }}</label>
                    <select name="f_{{ $fname }}">
                        <option value="">All</option>
                        @foreach($filterOptions[$fname] as $oid => $olabel)
                            <option value="{{ $oid }}" {{ ($filters['f_'.$fname] ?? '') == $oid ? 'selected' : '' }}>{{ $olabel }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        @endforeach
        @foreach($m['fields'] as $fname => $fdef)
            @if(($fdef['type'] ?? '') === 'date')
                <div class="field" style="min-width:130px">
                    <label>From {{ Str::headline($fname) }}</label>
                    <input type="date" name="from_{{ $fname }}" value="{{ $filters['from_'.$fname] ?? '' }}">
                </div>
                <div class="field" style="min-width:130px">
                    <label>To</label>
                    <input type="date" name="to_{{ $fname }}" value="{{ $filters['to_'.$fname] ?? '' }}">
                </div>
            @endif
        @endforeach
        <button class="btn btn-outline btn-sm" type="submit">Filter</button>
        <a class="btn btn-outline btn-sm" href="{{ route('his.index', $module) }}">Reset</a>
    </form>
    <div class="table-wrap"><table>
        <thead><tr>
            @foreach($m['columns'] ?? array_slice(array_keys($m['fields']),0,5) as $col)
                <th>{{ Str::headline($col) }}</th>
            @endforeach
            <th style="width:220px">Actions</th>
        </tr></thead>
        <tbody>
        @forelse($records as $r)
            <tr>
                @foreach($m['columns'] ?? array_slice(array_keys($m['fields']),0,5) as $col)
                    <td>{{ \App\Support\Display::value($r, $col, $m) }}</td>
                @endforeach
                <td>
                    <a class="btn btn-outline btn-sm" href="{{ route('his.show', [$module,$r->id]) }}">View</a>
                    <a class="btn btn-outline btn-sm" href="{{ route('his.edit', [$module,$r->id]) }}">Edit</a>
                    @if(isset($m['print_view']))
                        <a class="btn btn-outline btn-sm" href="{{ route('his.print', [$module,$r->id]) }}" target="_blank">Print</a>
                    @endif
                    <form method="POST" action="{{ route('his.destroy', [$module,$r->id]) }}" style="display:inline" onsubmit="return confirm('Delete this record?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="99" class="muted" style="text-align:center;padding:30px">No records yet. <a href="{{ route('his.create',$module) }}">Create one</a>.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pagination">
        {{ $records->links() }}
    </div>
</div>
@endsection
