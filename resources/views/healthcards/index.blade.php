@extends('layouts.app')
@section('title', 'Health Cards')
@section('content')
<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:linear-gradient(135deg,#059669,#047857);border:none">
 <div>
  <h2 style="margin:0;color:#fff">💳 Health Cards</h2>
  <div style="color:rgba(255,255,255,.85);font-size:13px;margin-top:4px">{{ $cards->total() }} card(s) on file</div>
 </div>
 <div style="display:flex;gap:8px;flex-wrap:wrap">
  <a class="btn" style="background:#fff;color:#047857" href="{{ route('his.index','health_cards') }}">Manage Cards</a>
 </div>
</div>
<div class="card">
 <div class="table-wrap"><table>
  <thead><tr><th>Card No</th><th>Cardholder</th><th>Package</th><th>Valid</th><th>Discount</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @forelse($cards as $c)
   <tr>
    <td><b>{{ $c->card_no }}</b></td>
    <td>{{ $c->cardholder_name }}<br><span class="muted">{{ $c->patient->patient_no ?? '' }}</span></td>
    <td>{{ $c->package_name ?? '—' }}</td>
    <td>{{ $c->valid_from?->format('d M y') }} → {{ $c->valid_to?->format('d M y') ?? '∞' }}</td>
    <td>{{ $c->consult_discount ? 'Tk '.$c->consult_discount : $c->discount_percent.'%' }}</td>
    <td><span class="badge" style="background:{{ $c->isUsable() ? '#16a34a' : '#dc2626' }}">{{ $c->isUsable() ? 'Active' : ucfirst($c->status) }}</span></td>
    <td><a class="btn btn-outline btn-sm" href="{{ route('healthcards.label', $c) }}" target="_blank">Label</a></td>
   </tr>
  @empty
   <tr><td colspan="7" class="muted">No health cards yet — create via Health Cards module.</td></tr>
  @endforelse
  </tbody>
 </table></div>
 {{ $cards->links() }}
</div>
@endsection
