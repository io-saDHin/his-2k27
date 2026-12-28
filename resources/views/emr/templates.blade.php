@extends('layouts.app')
@section('title', 'Prescription Templates')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#7c3aed,#6d28d9);border:none">
  <div>
    <h2 style="margin:0;color:#fff">📋 Prescription Templates</h2>
    <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">{{ $templates->count() }} saved template(s)</div>
  </div>
  <a class="btn" style="background:#fff;color:#6d28d9" href="{{ route('emr.dashboard') }}">← Back to Queue</a>
</div>
@if(session('saved'))<div class="alert success">{{ session('saved') }}</div>@endif

<div class="card" style="margin-bottom:16px">
  <h3>New Template</h3>
  <p class="muted" style="font-size:13px">Tip: build a prescription in any EMR form, then use "Save as template" there — or fill this form manually.</p>
  <form method="POST" action="{{ route('emr.templates.store') }}">
    @csrf
    <div class="form-grid">
      <div><label>Template Name *</label><input type="text" name="name" required placeholder="e.g. URTI — Adult"></div>
      <div><label>Notes</label><input type="text" name="notes" placeholder="optional"></div>
    </div>
    <div id="tplItems"></div>
    <button type="button" class="btn btn-outline btn-sm" id="tplAdd">+ Add medicine</button>
    <button class="btn btn-primary" style="margin-left:8px">Save Template</button>
  </form>
</div>

<div class="card">
  <h3>Saved Templates ({{ $templates->count() }})</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Medicines</th><th>Items</th><th>Created</th><th></th></tr></thead>
    <tbody>
      @forelse($templates as $t)
      <tr>
        <td><strong>{{ $t->name }}</strong>@if($t->notes)<div class="muted" style="font-size:12px">{{ $t->notes }}</div>@endif</td>
        <td>
          @foreach($t->items as $it)
            <span style="display:inline-block;background:#eef2ff;border-radius:4px;padding:2px 8px;margin:2px 4px 2px 0;font-size:12px">
              {{ $it->name }}{{ $it->dose ? ' '.$it->dose : '' }}{{ $it->frequency ? ' · '.$it->frequency : '' }}{{ $it->duration ? ' · '.$it->duration : '' }}
            </span>
          @endforeach
        </td>
        <td>{{ $t->items->count() }}</td>
        <td class="muted">{{ $t->created_at->format('d M Y') }}</td>
        <td>
          <form method="POST" action="{{ route('emr.templates.destroy', $t) }}" onsubmit="return confirm('Delete template?')">@csrf @method('DELETE')
            <button class="btn btn-danger btn-sm">Delete</button>
          </form>
        </td>
      </tr>
      @empty
      <tr><td colspan="5" class="muted" style="text-align:center;padding:20px">No templates yet.</td></tr>
      @endforelse
    </tbody>
  </table></div>
</div>
@endsection

@push('scripts')
<script>
const MED_URL=@json(route('emr.medicines.search'));let ti=0;
const box=document.getElementById('tplItems');
function addRow(){const i=ti++;const d=document.createElement('div');
  d.style.cssText='display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto;gap:6px;margin-bottom:6px;align-items:end';
  d.innerHTML=`<div><label>Name</label><input type="hidden" name="items[${i}][medicine_id]"><input type="text" name="items[${i}][name]" class="tname" required></div>
    <div><label>Dose</label><input type="text" name="items[${i}][dose]"></div>
    <div><label>Freq</label><input type="text" name="items[${i}][frequency]"></div>
    <div><label>Duration</label><input type="text" name="items[${i}][duration]"></div>
    <div><label>Route</label><input type="text" name="items[${i}][route]"></div>
    <div><button type="button" class="btn btn-danger btn-sm tdel">✕</button></div>`;
  box.appendChild(d);d.querySelector('.tname').addEventListener('input',async e=>{
    const q=e.target.value.trim();if(q.length<2)return;
    const ms=await (await fetch(MED_URL+'?q='+encodeURIComponent(q))).json();
    if(ms.length){const m=ms[0];d.querySelector('[name$="[medicine_id]"]').value=m.id;e.target.value=m.name;}});
  d.querySelector('.tdel').onclick=()=>d.remove();}
document.getElementById('tplAdd').onclick=addRow;addRow();
</script>
@endpush
