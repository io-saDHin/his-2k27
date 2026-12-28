@extends('layouts.app')
@section('title', ($record ? 'Edit ' : 'New ').Str::singular($m['name']))
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#334155,#1e293b);border:none">
    <div>
        <h2 style="margin:0;color:#fff">{{ $record ? '✏️ Edit' : '➕ New' }} {{ Str::singular($m['name']) }}</h2>
        <div style="color:rgba(255,255,255,.8);font-size:13px;margin-top:4px">{{ $m['name'] }} · {{ $record ? 'Record #'.$record->id : 'Create a new record' }}</div>
    </div>
    <a class="btn" style="background:#fff;color:#1e293b" href="{{ route('his.index', $module) }}">← Back to list</a>
</div>
<div class="card">
    <form method="POST" action="{{ $record ? route('his.update', [$module,$record->id]) : route('his.store', $module) }}">
        @csrf
        @if($record) @method('PUT') @endif
        <div class="form-grid">
            @foreach($m['fields'] as $name => $def)
                @php
                    $type = $def['type'] ?? 'text';
                    $value = old($name, $record?->{$name});
                    $full = in_array($type, ['textarea']) ? 'full' : '';
                @endphp
                <div class="field {{ $full }} {{ $type === 'checkbox' ? 'checkbox-field' : '' }}">
                    @if($type === 'checkbox')
                        <input type="hidden" name="{{ $name }}" value="0">
                        <input type="checkbox" name="{{ $name }}" id="f_{{ $name }}" value="1" {{ $value ? 'checked' : '' }}>
                        <label for="f_{{ $name }}">{{ Str::headline($name) }}</label>
                    @else
                        <label for="f_{{ $name }}">{{ Str::headline($name) }} @if($def['required'] ?? false)<span class="req">*</span>@endif</label>
                        @if($type === 'textarea')
                            <textarea name="{{ $name }}" id="f_{{ $name }}">{{ $value }}</textarea>
                        @elseif($type === 'select')
                            <select name="{{ $name }}" id="f_{{ $name }}">
                                <option value="">—</option>
                                @foreach($def['options'] as $k => $v)
                                    <option value="{{ $k }}" {{ (string)$value === (string)$k ? 'selected' : '' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        @elseif($type === 'relation')
                            <select name="{{ $name }}" id="f_{{ $name }}">
                                <option value="">—</option>
                                @foreach($options[$name] ?? [] as $id => $label)
                                    <option value="{{ $id }}" {{ (string)$value === (string)$id ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="{{ $type === 'number' ? 'number' : ($type === 'date' ? 'date' : 'text') }}"
                                   name="{{ $name }}" id="f_{{ $name }}" value="{{ $value }}"
                                   step="{{ $type === 'number' ? 'any' : '1' }}">
                        @endif
                        @error($name)<div class="error">{{ $message }}</div>@enderror
                    @endif
                </div>
            @endforeach
        </div>
        <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">{{ $record ? 'Update' : 'Create' }}</button>
            <a class="btn btn-outline" href="{{ route('his.index', $module) }}">Cancel</a>
        </div>
    </form>
</div>
@endsection
