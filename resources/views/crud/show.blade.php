@extends('layouts.app')
@section('title', Str::singular($m['name']).' #'.$record->id)
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#334155,#1e293b);border:none">
    <div>
        <h2 style="margin:0;color:#fff">{{ $m['name'] }} <span style="font-weight:400;opacity:.8">#{{ $record->id }}</span></h2>
        <div style="color:rgba(255,255,255,.8);font-size:13px;margin-top:4px">{{ Str::singular($m['name']) }} details</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn" style="background:#fff;color:#1e293b" href="{{ route('his.index', $module) }}">← Back</a>
        <a class="btn btn-outline" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('his.edit', [$module,$record->id]) }}">✏️ Edit</a>
        @if(isset($m['print_view']))
            <a class="btn" style="background:#0f766e;color:#fff" href="{{ route('his.print', [$module,$record->id]) }}" target="_blank">🖨️ Print</a>
        @endif
    </div>
</div>
<div class="card">
    <div class="table-wrap"><table>
        <tbody>
        @foreach($m['fields'] as $name => $def)
            <tr>
                <th style="width:220px">{{ Str::headline($name) }}</th>
                <td>
                    @if(($def['type'] ?? '') === 'textarea')
                        {!! nl2br(e(\App\Support\Display::value($record, $name, $m))) !!}
                    @elseif(($def['type'] ?? '') === 'checkbox')
                        <span class="badge {{ $record->{$name} ? 'green' : 'gray' }}">{{ $record->{$name} ? 'Yes' : 'No' }}</span>
                    @else
                        {{ \App\Support\Display::value($record, $name, $m) }}
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endsection
