@extends('layouts.app')
@section('title', 'EMR — ' . $visit->patient->full_name)
@section('content')
@php $v = $visit->vitals ?? []; @endphp
<style>
  .tag { padding:5px 12px; border-radius:14px; border:1px solid var(--border); background:transparent; color:var(--text); font-size:12px; cursor:pointer; }
  .tag.on { background:#2563eb; border-color:#2563eb; color:#fff; }
  .emr-savebar { position:sticky; bottom:0; z-index:20; background:var(--card); border:1px solid var(--border); border-radius:12px; padding:12px 16px; display:flex; gap:10px; flex-wrap:wrap; box-shadow:0 -4px 16px rgba(15,23,42,.08); }
  #medSuggest, #icdResults { background:var(--card); color:var(--text); }
</style>
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#0f766e,#115e59);border:none">
  <div>
    <h2 style="margin:0;color:#fff">🩺 {{ $visit->patient->full_name }}</h2>
    <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">
      {{ $visit->patient->patient_no }} · {{ ucfirst($visit->patient->gender) }} ·
      DOB {{ $visit->patient->dob ? \Carbon\Carbon::parse($visit->patient->dob)->format('d M Y') : '—' }} · {{ $visit->patient->blood_group ?: '—' }}
      @if($visit->opdToken) · Token #{{ $visit->opdToken->token_no }} @endif
    </div>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <span class="badge" style="background:#fff;color:#115e59">{{ str_replace('_', ' ', $visit->queue_status) }}</span>
    <a class="btn btn-outline btn-sm" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('emr.history', $visit->patient) }}">History</a>
    <a class="btn btn-outline btn-sm" style="background:rgba(255,255,255,.15);border-color:rgba(255,255,255,.4);color:#fff" href="{{ route('emr.print', $visit) }}" target="_blank">Print Rx</a>
    @if($visit->queue_status !== 'done')
    <form method="POST" action="{{ route('emr.complete', $visit) }}">@csrf
      <button class="btn btn-sm" style="background:#fff;color:#115e59" type="submit">Complete Visit</button>
    </form>
    @endif
  </div>
</div>

@if(session('saved'))<div class="alert success">{{ session('saved') }}</div>@endif

<form method="POST" action="{{ route('emr.update', $visit) }}" id="emrForm">
@csrf @method('PUT')

{{-- ============ CHIEF COMPLAINT ============ --}}
<div class="card" style="margin-bottom:16px">
  <h3>Chief Complaint</h3>
  <div class="form-grid">
    <div class="full"><label>Complaint</label>
      <input type="text" name="chief_complaint" id="complaintInput" list="complaintList" value="{{ $visit->chief_complaint }}" placeholder="e.g. Fever and headache for 3 days">
      <datalist id="complaintList">
        @foreach(\App\Http\Controllers\EmrController::complaintTags() as $t)<option value="{{ $t }}">@endforeach
      </datalist>
    </div>
    <div class="full"><label>Quick tags</label>
      <div id="tagBox" style="display:flex;flex-wrap:wrap;gap:6px">
        @foreach(\App\Http\Controllers\EmrController::complaintTags() as $t)
        <button type="button" class="tag" data-tag="{{ $t }}">{{ $t }}</button>
        @endforeach
      </div>
      <input type="hidden" name="complaint_tags" id="complaintTags" value="{{ $visit->complaint_tags }}">
    </div>
  </div>
</div>

{{-- ============ VITALS ============ --}}
<div class="card" style="margin-bottom:16px">
  <h3>Vitals</h3>
  <div class="form-grid">
    <div><label>BP Systolic</label><input type="number" step="0.1" name="vitals[bp_s]" value="{{ $v['bp_s'] ?? '' }}"></div>
    <div><label>BP Diastolic</label><input type="number" step="0.1" name="vitals[bp_d]" value="{{ $v['bp_d'] ?? '' }}"></div>
    <div><label>Pulse (bpm)</label><input type="number" name="vitals[pulse]" value="{{ $v['pulse'] ?? '' }}"></div>
    <div><label>Temp (°C)</label><input type="number" step="0.1" name="vitals[temp]" value="{{ $v['temp'] ?? '' }}"></div>
    <div><label>Weight (kg)</label><input type="number" step="0.1" name="vitals[weight]" id="wInput" value="{{ $v['weight'] ?? '' }}"></div>
    <div><label>Height (cm)</label><input type="number" step="0.1" name="vitals[height]" id="hInput" value="{{ $v['height'] ?? '' }}"></div>
    <div><label>BMI</label><input type="text" id="bmiOut" value="{{ $v['bmi'] ?? '' }}" readonly></div>
    <div><label>SpO₂ (%)</label><input type="number" name="vitals[spo2]" value="{{ $v['spo2'] ?? '' }}"></div>
    <div><label>Blood Sugar</label><input type="number" step="0.1" name="vitals[sugar]" value="{{ $v['sugar'] ?? '' }}"></div>
  </div>
</div>

{{-- ============ HISTORY ============ --}}
<div class="card" style="margin-bottom:16px">
  <h3>History</h3>
  <div class="form-grid">
    <div><label>Past Medical History</label><textarea name="pmh" rows="2">{{ $visit->pmh }}</textarea></div>
    <div><label>Surgical History</label><textarea name="surgical_history" rows="2">{{ $visit->surgical_history }}</textarea></div>
    <div><label>Drug Allergy</label><textarea name="drug_allergy" rows="2">{{ $visit->drug_allergy }}</textarea></div>
    <div><label>Family History</label><textarea name="family_history" rows="2">{{ $visit->family_history }}</textarea></div>
    <div><label>Social History</label><textarea name="social_history" rows="2">{{ $visit->social_history }}</textarea></div>
  </div>
</div>

{{-- ============ EXAMINATION + DIAGNOSIS ============ --}}
<div class="card" style="margin-bottom:16px">
  <h3>Examination &amp; Diagnosis</h3>
  <div class="form-grid">
    <div class="full"><label>Physical Examination Findings (system-wise)</label>
      <textarea name="pe_findings" rows="3" placeholder="CVS: ... RS: ... Abdominal: ...">{{ $visit->pe_findings }}</textarea></div>
    <div class="full"><label>Provisional Diagnosis</label>
      <input type="text" name="provisional_diagnosis" value="{{ $visit->provisional_diagnosis }}"></div>
    <div class="full"><label>ICD-10 Code <span class="muted">(search)</span></label>
      <input type="text" id="icdSearch" placeholder="Type code or description…" autocomplete="off">
      <input type="hidden" name="icd10_code" id="icdCode" value="{{ $visit->icd10_code }}">
      <input type="hidden" name="icd10_desc" id="icdDesc" value="{{ $visit->icd10_desc }}">
      <div id="icdResults" style="border:1px solid var(--border,#ccc);border-radius:6px;max-height:180px;overflow:auto;display:none"></div>
      <div id="icdChosen" class="muted" style="margin-top:4px">{{ $visit->icd10_code ? $visit->icd10_code . ' — ' . $visit->icd10_desc : 'No code selected' }}</div>
    </div>
    <div class="full"><label>Final Diagnosis</label>
      <input type="text" name="final_diagnosis" value="{{ $visit->final_diagnosis }}"></div>
    <div><label>Consultation Fee</label><input type="number" step="0.01" name="fee" value="{{ $visit->fee }}"></div>
    <div><label>Follow-up Date</label><input type="date" name="follow_up_date" value="{{ $visit->follow_up_date?->format('Y-m-d') }}"></div>
  </div>
</div>

{{-- ============ PRESCRIPTION ============ --}}
<div class="card" style="margin-bottom:16px">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
    <h3 style="margin:0">Prescription</h3>
    <div style="display:flex;gap:8px;align-items:center">
      <select id="templateSelect" class="btn-outline" style="padding:8px 12px;border:1px solid var(--border);border-radius:6px;background:var(--input-bg);color:var(--text)"><option value="">Load template…</option>
        @foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
      </select>
      <button type="button" class="btn btn-outline btn-sm" id="saveTemplateBtn">Save as template</button>
    </div>
  </div>
  <div class="table-wrap"><table id="rxTable">
    <thead><tr>
      <th>Medicine</th><th>Dose</th><th>Frequency</th><th>Duration</th><th>Route</th><th>Instruction</th><th>Qty</th><th></th>
    </tr></thead>
    <tbody>
      @foreach($visit->prescriptionItems as $i => $rx)
      <tr>
        <td><input type="hidden" name="rx[{{ $i }}][medicine_id]" value="{{ $rx->medicine_id }}">
            <input type="text" name="rx[{{ $i }}][name]" class="rx-name" value="{{ $rx->name }}" data-medicine></td>
        <td><input type="text" name="rx[{{ $i }}][dose]" value="{{ $rx->dose }}" placeholder="500mg"></td>
        <td><input type="text" name="rx[{{ $i }}][frequency]" value="{{ $rx->frequency }}" placeholder="1-0-1"></td>
        <td><input type="text" name="rx[{{ $i }}][duration]" value="{{ $rx->duration }}" placeholder="5 days"></td>
        <td><select name="rx[{{ $i }}][route]"><option value="">—</option>
          @foreach(['PO','IV','IM','SC','Topical','Inhalation','Sublingual','PR'] as $r)
          <option {{ $rx->route === $r ? 'selected' : '' }}>{{ $r }}</option>@endforeach</select></td>
        <td><input type="text" name="rx[{{ $i }}][instruction]" value="{{ $rx->instruction }}" placeholder="after food"></td>
        <td><input type="number" name="rx[{{ $i }}][qty]" value="{{ $rx->qty }}" style="width:70px"></td>
        <td><button type="button" class="btn btn-danger btn-sm rx-del">✕</button></td>
      </tr>
      @endforeach
    </tbody>
  </table></div>
  <button type="button" class="btn btn-outline btn-sm" id="addRx" style="margin-top:8px">+ Add medicine</button>
  <div id="medSuggest" style="position:absolute;background:#fff;border:1px solid #ccc;border-radius:6px;max-height:200px;overflow:auto;display:none;z-index:50;min-width:280px"></div>
</div>

{{-- ============ INVESTIGATIONS ============ --}}
<div class="card" style="margin-bottom:16px">
  <h3>Investigation Orders <span class="muted">(linked to LIS)</span></h3>
  @php $orderedTests = $visit->labOrders->flatMap->items->pluck('lab_test_id')->all(); @endphp
  <div style="display:flex;flex-wrap:wrap;gap:8px">
    @foreach($labTests as $t)
    <label style="display:flex;gap:4px;align-items:center;padding:4px 8px;border:1px solid var(--border,#ddd);border-radius:14px;cursor:pointer">
      <input type="checkbox" name="investigations[]" value="{{ $t->id }}" {{ in_array($t->id, $orderedTests) ? 'checked' : '' }}>
      {{ $t->name }} <span class="muted">({{ $t->code }})</span>
    </label>
    @endforeach
  </div>
</div>

{{-- ============ REFERRAL + ADVICE ============ --}}
<div class="card" style="margin-bottom:16px">
  <h3>Referral &amp; Advice</h3>
  <div class="form-grid">
    <div><label>Referral Type</label>
      <select name="referral_type"><option value="">— None —</option>
        <option value="specialist" {{ $visit->referral_type === 'specialist' ? 'selected' : '' }}>Specialist</option>
        <option value="ipd" {{ $visit->referral_type === 'ipd' ? 'selected' : '' }}>IPD Admission</option>
        <option value="other" {{ $visit->referral_type === 'other' ? 'selected' : '' }}>Other</option>
      </select></div>
    <div><label>Refer To</label>
      <input type="text" name="referral_to" value="{{ $visit->referral_to }}" placeholder="Specialist / ward"></div>
    <div class="full"><label>Advice / Notes for Patient</label>
      <textarea name="advice" rows="3">{{ $visit->advice }}</textarea></div>
  </div>
</div>

<div class="emr-savebar" style="margin-bottom:30px">
  <button class="btn btn-primary" type="submit">💾 Save EMR</button>
  <a class="btn btn-outline" href="{{ route('emr.print', $visit) }}" target="_blank">🖨️ Print / PDF</a>
  <span class="muted" style="align-self:center;font-size:12px">Auto-saves on submit · vitals & BMI calculate live</span>
</div>
</form>
@endsection

@push('scripts')
<script>
const ICD = @json(\App\Http\Controllers\EmrController::ICD10);
const MED_URL = @json(route('emr.medicines.search'));
const RX_TEMPLATE_URL = @json(url('/emr/templates'));

// ---- BMI ----
function bmi(){const w=parseFloat(document.getElementById('wInput').value),h=parseFloat(document.getElementById('hInput').value);
  document.getElementById('bmiOut').value=(w&&h)?(w/Math.pow(h/100,2)).toFixed(1):'';}
document.getElementById('wInput').oninput=bmi;document.getElementById('hInput').oninput=bmi;bmi();

// ---- complaint tags ----
const tagBox=document.getElementById('tagBox'),tagInput=document.getElementById('complaintTags');
let tags=tagInput.value?tagInput.value.split(',').map(s=>s.trim()).filter(Boolean):[];
function renderTags(){tagInput.value=tags.join(',');tagBox.querySelectorAll('.tag').forEach(b=>{
  const on=tags.includes(b.dataset.tag);b.style.background=on?'#2563eb':'transparent';b.style.color=on?'#fff':'';});}
tagBox.addEventListener('click',e=>{const b=e.target.closest('.tag');if(!b)return;
  const t=b.dataset.tag;tags=tags.includes(t)?tags.filter(x=>x!==t):[...tags,t];renderTags();});
renderTags();

// ---- ICD-10 search ----
const icdSearch=document.getElementById('icdSearch'),icdResults=document.getElementById('icdResults');
icdSearch.addEventListener('input',()=>{const q=icdSearch.value.toLowerCase();
  if(q.length<1){icdResults.style.display='none';return;}
  const hits=ICD.filter(c=>(c[0]+' '+c[1]).toLowerCase().includes(q)).slice(0,10);
  icdResults.innerHTML=hits.map(c=>`<div class="icd-hit" data-c="${c[0]}" data-d="${c[1]}" style="padding:6px 10px;cursor:pointer">${c[0]} — ${c[1]}</div>`).join('');
  icdResults.style.display=hits.length?'block':'none';});
icdResults.addEventListener('click',e=>{const h=e.target.closest('.icd-hit');if(!h)return;
  document.getElementById('icdCode').value=h.dataset.c;document.getElementById('icdDesc').value=h.dataset.d;
  document.getElementById('icdChosen').textContent=h.dataset.c+' — '+h.dataset.d;
  icdResults.style.display='none';icdSearch.value=h.dataset.c;});

// ---- Rx rows ----
const tbody=document.querySelector('#rxTable tbody');let rowIdx=tbody.querySelectorAll('tr').length;
function bindRow(row){const name=row.querySelector('.rx-name'),sug=document.getElementById('medSuggest');
  name.addEventListener('input',()=>{const q=name.value.trim();
    if(q.length<2){sug.style.display='none';return;}
    fetch(MED_URL+'?q='+encodeURIComponent(q)).then(r=>r.json()).then(ms=>{
      if(!ms.length){sug.style.display='none';return;}
      sug.innerHTML=ms.map(m=>`<div class="med-hit" data-id="${m.id}" data-n="${m.name}" style="padding:6px 10px;cursor:pointer">${m.name} <span class="muted">${m.generic_name||''} · ${m.unit} · ${m.price}</span></div>`).join('');
      sug.style.display='block';
      sug.querySelectorAll('.med-hit').forEach(h=>h.onclick=()=>{
        name.value=h.dataset.n;row.querySelector('[name$="[medicine_id]"]').value=h.dataset.id;sug.style.display='none';});
    });});}
tbody.querySelectorAll('tr').forEach(bindRow);
document.getElementById('addRx').onclick=()=>{const i=rowIdx++;
  const tr=document.createElement('tr');tr.innerHTML=`
    <td><input type="hidden" name="rx[${i}][medicine_id]"><input type="text" name="rx[${i}][name]" class="rx-name" data-medicine></td>
    <td><input type="text" name="rx[${i}][dose]" placeholder="500mg"></td>
    <td><input type="text" name="rx[${i}][frequency]" placeholder="1-0-1"></td>
    <td><input type="text" name="rx[${i}][duration]" placeholder="5 days"></td>
    <td><select name="rx[${i}][route]"><option value="">—</option><option>PO</option><option>IV</option><option>IM</option><option>SC</option><option>Topical</option><option>Inhalation</option></select></td>
    <td><input type="text" name="rx[${i}][instruction]" placeholder="after food"></td>
    <td><input type="number" name="rx[${i}][qty]" style="width:70px"></td>
    <td><button type="button" class="btn btn-danger btn-sm rx-del">✕</button></td>`;
  tbody.appendChild(tr);bindRow(tr);};
tbody.addEventListener('click',e=>{const b=e.target.closest('.rx-del');if(b)b.closest('tr').remove();});
document.addEventListener('click',e=>{if(!e.target.closest('#medSuggest')&&!e.target.classList.contains('rx-name'))document.getElementById('medSuggest').style.display='none';});

// ---- templates ----
document.getElementById('templateSelect').onchange=async function(){
  if(!this.value)return;const t=await (await fetch(RX_TEMPLATE_URL+'/'+this.value+'/json')).json();
  tbody.innerHTML='';rowIdx=0;
  t.items.forEach(it=>{const i=rowIdx++;const tr=document.createElement('tr');tr.innerHTML=`
    <td><input type="hidden" name="rx[${i}][medicine_id]" value="${it.medicine_id||''}"><input type="text" name="rx[${i}][name]" class="rx-name" value="${it.name||''}"></td>
    <td><input type="text" name="rx[${i}][dose]" value="${it.dose||''}"></td>
    <td><input type="text" name="rx[${i}][frequency]" value="${it.frequency||''}"></td>
    <td><input type="text" name="rx[${i}][duration]" value="${it.duration||''}"></td>
    <td><input type="text" name="rx[${i}][route]" value="${it.route||''}"></td>
    <td><input type="text" name="rx[${i}][instruction]" value="${it.instruction||''}"></td>
    <td><input type="number" name="rx[${i}][qty]" value="${it.qty||''}" style="width:70px"></td>
    <td><button type="button" class="btn btn-danger btn-sm rx-del">✕</button></td>`;
    tbody.appendChild(tr);bindRow(tr);});};
document.getElementById('saveTemplateBtn').onclick=()=>{
  const items=[...tbody.querySelectorAll('tr')].map(tr=>({
    name:tr.querySelector('.rx-name').value,
    medicine_id:tr.querySelector('[name$="[medicine_id]"]').value||null,
    dose:tr.querySelector('[name$="[dose]"]').value,
    frequency:tr.querySelector('[name$="[frequency]"]').value,
    duration:tr.querySelector('[name$="[duration]"]').value,
    route:tr.querySelector('[name$="[route]"]').value,
    instruction:tr.querySelector('[name$="[instruction]"]').value,
    qty:tr.querySelector('[name$="[qty]"]').value||null})).filter(i=>i.name);
  if(!items.length)return alert('Add at least one medicine first.');
  const name=prompt('Template name:');if(!name)return;
  const fd=new FormData();fd.append('name',name);items.forEach((it,i)=>{for(const k in it)fd.append(`items[${i}][${k}]`,it[k]??'');});
  fetch(RX_TEMPLATE_URL,{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content||''},body:fd}).then(()=>location.reload());};
</script>
@endpush
