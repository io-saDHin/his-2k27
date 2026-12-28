@extends('layouts.app')
@section('title', 'Cash Register')
@section('content')
<div class="row" style="display:flex;gap:8px;align-items:center;margin-bottom:14px;flex-wrap:wrap">
 <h2 style="margin:0">Cash Register</h2><span style="flex:1"></span>
 <a class="btn btn-outline" href="{{ route('billing.handover') }}">Handover Report</a>
 <a class="btn btn-outline" href="{{ route('billing.dashboard') }}">← Billing</a>
</div>

@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div style="display:grid;grid-template-columns:{{ $open ? '1fr 2fr' : '2fr' }};gap:14px">
 @if($open)
 <div class="card" style="border-left:4px solid #16a34a">
  <h3>Open Session — {{ $open->counter }}</h3>
  <table>
   <tr><td class="muted">Cashier</td><td>{{ $open->cashier->name ?? '—' }}</td></tr>
   <tr><td class="muted">Opened</td><td>{{ $open->opened_at->format('d M Y H:i') }}</td></tr>
   <tr><td class="muted">Opening balance</td><td>Tk {{ number_format($open->opening_balance,2) }}</td></tr>
   <tr><td class="muted">Cash collected</td><td><b>Tk {{ number_format($open->cashReceived(),2) }}</b></td></tr>
   <tr><td class="muted">Expected balance</td><td><b>Tk {{ number_format($open->expectedBalance(),2) }}</b></td></tr>
  </table>
  <h3 style="margin-top:14px">Close Register</h3>
  <form method="POST" action="{{ route('billing.cash.close',$open) }}">@csrf
   <label>Actual cash counted (Tk)</label><input type="number" step="0.01" min="0" name="actual_closing" required>
   <label>Notes</label><input name="notes" placeholder="Optional">
   <button class="btn" style="background:#dc2626">Close &amp; Hand Over</button>
  </form>
 </div>
 @else
 <div class="card">
  <h3>Open a Register</h3>
  <form method="POST" action="{{ route('billing.cash.open') }}">@csrf
   <label>Counter name</label><input name="counter" value="Counter 1" required>
   <label>Opening balance (Tk)</label><input type="number" step="0.01" min="0" name="opening_balance" value="0" required>
   <label>Notes</label><input name="notes">
   <button class="btn">Open Register</button>
  </form>
 </div>
 @endif

 <div class="card">
  <h3>Session History</h3>
  <div class="table-wrap"><table>
   <thead><tr><th>Counter</th><th>Cashier</th><th>Opened</th><th>Closed</th><th style="text-align:right">Expected</th><th style="text-align:right">Actual</th><th style="text-align:right">Variance</th><th>Status</th></tr></thead>
   <tbody>
   @forelse($sessions as $s)
    <tr>
     <td>{{ $s->counter }}</td><td>{{ $s->cashier->name ?? '—' }}</td>
     <td>{{ $s->opened_at?->format('d M y H:i') }}</td><td>{{ $s->closed_at?->format('d M y H:i') ?? '—' }}</td>
     <td style="text-align:right">{{ $s->expected_closing!==null?number_format($s->expected_closing,2):number_format($s->expectedBalance(),2) }}</td>
     <td style="text-align:right">{{ $s->actual_closing!==null?number_format($s->actual_closing,2):'—' }}</td>
     <td style="text-align:right" class="{{ abs($s->variance??0)>0.01?'text-danger':'' }}">{{ $s->variance!==null?number_format($s->variance,2):'—' }}</td>
     <td><span class="badge" style="background:{{ $s->status==='open'?'#dcfce7':'#f1f5f9' }}">{{ ucfirst($s->status) }}</span></td>
    </tr>
   @empty<tr><td colspan="8" class="muted">No sessions yet.</td></tr>@endforelse
   </tbody>
  </table></div>
  {{ $sessions->links() }}
 </div>
</div>
@endsection
