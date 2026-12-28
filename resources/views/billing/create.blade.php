@extends('layouts.app')
@section('title', 'New Invoice')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#1d4ed8,#1e40af);border:none">
 <div>
  <h2 style="margin:0;color:#fff">🧾 New Invoice</h2>
  <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">{{ now()->format('l, d F Y') }} · items, discounts & tax</div>
 </div>
 <a class="btn" style="background:#fff;color:#1e40af" href="{{ route('billing.dashboard') }}">← Back</a>
</div>
<div class="card" style="max-width:900px">
 @if($errors->any())<div class="alert error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
 <form method="POST" action="{{ route('billing.store') }}">@csrf
  <div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
   <div><label>Patient *</label>
    <select name="patient_id" required>
     <option value="">— select —</option>
     @foreach($patients as $p)<option value="{{ $p->id }}" data-phone="{{ $p->phone }}" {{ old('patient_id')==$p->id?'selected':'' }}>{{ $p->full_name }} ({{ $p->patient_no }})</option>@endforeach
    </select></div>
   <div><label>Service Type *</label>
    <select name="service_type">@foreach($serviceTypes as $k=>$v)<option value="{{ $k }}" {{ old('service_type')==$k?'selected':'' }}>{{ $v }}</option>@endforeach</select></div>
   <div><label>Doctor</label>
    <select name="doctor_id"><option value="">—</option>@foreach($doctors as $d)<option value="{{ $d->id }}" {{ old('doctor_id')==$d->id?'selected':'' }}>{{ $d->name }}</option>@endforeach</select></div>
   <div><label>Guarantor / Company</label>
    <select name="guarantor_id"><option value="">— self pay —</option>@foreach($guarantors as $g)<option value="{{ $g->id }}" {{ old('guarantor_id')==$g->id?'selected':'' }}>{{ $g->name }}{{ $g->company ? ' ('.$g->company.')' : '' }}</option>@endforeach</select></div>
   <div><label>Date *</label><input type="date" name="date" value="{{ old('date', today()->toDateString()) }}" required></div>
   <div><label>Due Date</label><input type="date" name="due_date" value="{{ old('due_date') }}"></div>
   <div><label>Billing Counter</label><input name="counter" value="{{ old('counter', $openRegister->counter ?? '') }}" placeholder="Counter 1"></div>
   <div><label>Discount Type</label>
    <select name="discount_type_id"><option value="">— none —</option>
     @foreach($discountTypes as $dt)<option value="{{ $dt->id }}" data-kind="{{ $dt->kind }}" data-value="{{ $dt->value }}" {{ old('discount_type_id')==$dt->id?'selected':'' }}>{{ $dt->name }} ({{ $dt->kind==='percent' ? $dt->value.'%' : 'Tk '.$dt->value }}){{ $dt->requires_approval?' — needs approval':'' }}</option>
    @endforeach</select></div>
   <div><label>Health Card</label>
    <select name="health_card_id"><option value="">— none —</option>
     @foreach($healthCards as $hc)<option value="{{ $hc->id }}" data-consult="{{ $hc->consult_discount }}" data-pct="{{ $hc->discount_percent }}" data-patient="{{ $hc->patient_id }}" data-phone="{{ $hc->phone ?: ($hc->patient->phone ?? '') }}" {{ old('health_card_id')==$hc->id?'selected':'' }}>{{ $hc->card_no }} — {{ $hc->cardholder_name }} ({{ $hc->consult_discount ? 'Tk '.$hc->consult_discount : $hc->discount_percent.'%' }}){{ $hc->valid_to && $hc->valid_to->isPast() ? ' EXPIRED' : '' }}</option>
    @endforeach</select>
    <p class="muted" id="hcHint" style="font-size:11px;margin-top:3px"></p>
    <p class="muted" style="font-size:11px;margin-top:3px">Member discount auto-applied — no approval needed. Matching card is auto-suggested by patient phone.</p></div>
  </div>

  <h3 style="margin:16px 0 8px">Items</h3>
  <div class="table-wrap"><table id="items">
   <thead><tr><th style="width:40%">Description</th><th>Qty</th><th>Unit Price</th><th>Discount</th><th>Tax</th><th>Amount</th><th></th></tr></thead>
   <tbody>
    <tr class="item-row">
     <td><input name="items[0][description]" placeholder="e.g. Consultation fee"></td>
     <td><input name="items[0][quantity]" type="number" step="0.01" min="0" value="1" style="width:80px"></td>
     <td><input name="items[0][unit_price]" type="number" step="0.01" min="0" value="0" style="width:110px"></td>
     <td><input name="items[0][discount]" type="number" step="0.01" min="0" value="0" style="width:90px"></td>
     <td><input name="items[0][tax]" type="number" step="0.01" min="0" value="0" style="width:90px"></td>
     <td class="amt muted">0.00</td>
     <td><button type="button" class="btn btn-outline btn-sm" onclick="this.closest('tr').remove()">×</button></td>
    </tr>
   </tbody>
  </table></div>
  <button type="button" class="btn btn-outline btn-sm" style="margin-top:8px" onclick="addRow()">+ Add item</button>

  <div style="margin-top:16px;max-width:340px;margin-left:auto">
   <div class="row" style="display:flex;justify-content:space-between;padding:4px 0"><span class="muted">Subtotal</span><b id="sub">0.00</b></div>
   <div class="row" style="display:flex;justify-content:space-between;padding:4px 0"><span class="muted">Item discounts</span><b id="idis">0.00</b></div>
   <div class="row" style="display:flex;justify-content:space-between;padding:4px 0"><span class="muted">Type discount</span><b id="tdis">0.00</b></div>
   <div class="row" style="display:flex;justify-content:space-between;padding:4px 0"><span class="muted">Tax</span><b id="tax">0.00</b></div>
   <div class="row" style="display:flex;justify-content:space-between;padding:8px 0;border-top:2px solid #e2e8f0;font-size:18px"><span>Total</span><b id="tot" style="color:#0e7490">0.00</b></div>
  </div>

  <label>Notes</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea>
  <button class="btn btn-primary" type="submit">🧾 Create Invoice</button>
 </form>
</div>
<script>
let n = 1;
function addRow(){
 const r = document.querySelector('#items tbody tr').cloneNode(true);
 r.querySelectorAll('input').forEach(i=>{i.name=i.name.replace(/items\[\d+\]/,'items['+n+']'); i.value = i.name.includes('quantity')?'1':'0';});
 document.querySelector('#items tbody').appendChild(r); n++; recalc();
}
function recalc(){
 let sub=0, dis=0, tax=0;
 document.querySelectorAll('#items tbody tr').forEach(r=>{
  const q=+r.querySelector('[name$="[quantity]"]').value||0, p=+r.querySelector('[name$="[unit_price]"]').value||0;
  const d=+r.querySelector('[name$="[discount]"]').value||0, t=+r.querySelector('[name$="[tax]"]').value||0;
  const amt=q*p-d+t; r.querySelector('.amt').textContent=amt.toFixed(2);
  sub+=q*p; dis+=d; tax+=t;
 });
 const sel=document.querySelector('[name=discount_type_id]');
 const o=sel.options[sel.selectedIndex]; let td=0;
 if(o.value){ const v=+o.dataset.value; td = o.dataset.kind==='percent' ? (sub-dis)*v/100 : Math.min(v, sub-dis); }
 document.getElementById('sub').textContent=sub.toFixed(2);
 document.getElementById('idis').textContent=dis.toFixed(2);
 document.getElementById('tdis').textContent=td.toFixed(2);
 document.getElementById('tax').textContent=tax.toFixed(2);
 document.getElementById('tot').textContent=(sub-dis-td+tax).toFixed(2);
}
document.addEventListener('input',recalc);
document.addEventListener('change',recalc);
recalc();

// health card auto-suggest: match patient by id, else by phone digits
const pSel=document.querySelector('select[name=patient_id]');
const hcSel=document.querySelector('select[name=health_card_id]');
function digits(s){return (s||'').replace(/\D/g,'');}
function suggestCard(){
 if(!hcSel||!pSel)return;
 const opt=pSel.options[pSel.selectedIndex];
 const pid=pSel.value, phone=digits(opt?opt.dataset.phone:'');
 let best=null;
 for(const o of hcSel.options){
  if(!o.value)continue;
  const samePatient=o.dataset.patient===pid;
  const samePhone=phone&&digits(o.dataset.phone)===phone;
  if(samePatient){best=o;break;}
  if(samePhone&&!best)best=o;
 }
 hcSel.value=best?best.value:'';
 const hint=document.getElementById('hcHint');
 if(hint)hint.textContent=best?('Auto-matched: '+best.textContent.trim()):'';
}
pSel&&pSel.addEventListener('change',suggestCard);
hcSel&&hcSel.addEventListener('change',()=>{const h=document.getElementById('hcHint');if(h)h.textContent='';});
suggestCard();

</script>
@endsection
