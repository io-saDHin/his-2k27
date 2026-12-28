@extends('doctor.layout')
@section('title','Apply Leave')
@section('content')
<div class="row"><h1 class="pg" style="margin:0">Leave / Schedule Change Request</h1></div>
<div class="card" style="max-width:560px">
 @if($errors->any())<div class="errs">{{ $errors->first() }}</div>@endif
 <form method="POST" action="{{ route('doctor.leave.store') }}">@csrf
  <label>Request Type</label>
  <select name="type" id="rtype">
   <option value="leave">Leave (day off)</option>
   <option value="schedule_change">Schedule change</option>
  </select>
  <div class="row">
   <div style="flex:1"><label>From</label><input type="date" name="from_date" required></div>
   <div style="flex:1"><label>To</label><input type="date" name="to_date" required></div>
  </div>
  <div id="sug" style="display:none">
   <h2 class="sec">Proposed schedule</h2>
   <div class="row">
    <div style="flex:1"><label>Day (0=Sun … 6=Sat)</label><input type="number" name="proposed_day" min="0" max="6"></div>
    <div style="flex:1"><label>Room</label><input name="proposed_room" maxlength="50"></div>
   </div>
   <div class="row">
    <div style="flex:1"><label>Start</label><input name="proposed_start" placeholder="09:00"></div>
    <div style="flex:1"><label>End</label><input name="proposed_end" placeholder="17:00"></div>
   </div>
  </div>
  <label>Reason</label><textarea name="reason" rows="3" maxlength="1000" placeholder="Optional"></textarea>
  <button class="btn">Submit Request</button>
 </form>
</div>
<script>
document.getElementById('rtype').addEventListener('change',e=>{
 document.getElementById('sug').style.display=e.target.value==='schedule_change'?'block':'none';
});
</script>
@endsection
