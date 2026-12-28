@extends('portal.layout')
@section('title','Pay Invoice')
@section('content')
<h1 class="pg">Pay Invoice {{ $invoice->invoice_no }}</h1>
<div class="card" style="max-width:520px">
 <p><b>Patient:</b> {{ $invoice->patient->full_name }} ({{ $invoice->patient->patient_no }})</p>
 <p><b>Total:</b> Tk {{ number_format($invoice->total,2) }} · <b>Paid:</b> Tk {{ number_format($invoice->amount_received,2) }} · <b>Balance:</b> Tk {{ number_format($balance,2) }}</p>
 @if($errors->any())<div class="errs">{{ $errors->first() }}</div>@endif
 <form method="POST" action="{{ route('portal.bills.pay.post', $invoice) }}">@csrf
  <label>Amount (Tk)</label><input type="number" step="0.01" name="amount" value="{{ old('amount', $balance) }}" max="{{ $balance }}" required>
  <label>Payment Method</label>
  <select name="method">
   <option value="bkash">bKash</option><option value="nagad">Nagad</option>
   <option value="card">Card</option><option value="cocket">Cocket / Rocket</option>
  </select>
  <label>Mobile number (for wallet payments)</label><input name="phone" value="{{ old('phone', auth('portal')->user()->phone) }}">
  <p class="muted" style="font-size:12.5px">You will be redirected to the gateway to authorize the payment. In this demo environment the payment is simulated and reconciled instantly.</p>
  <button class="btn">Pay Tk {{ number_format($balance,2) }}</button>
  <a class="btn sec" href="{{ route('portal.bills') }}">Cancel</a>
 </form>
</div>
@endsection
