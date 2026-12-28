<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Death Certificate {{ $record->certificate_no }}</title>
<style>
    body { font-family: Georgia, serif; max-width:800px; margin:40px auto; color:#111; }
    h1 { text-align:center; letter-spacing:2px; font-size:22px; }
    .sub { text-align:center; color:#555; margin-bottom:30px; }
    table { width:100%; border-collapse:collapse; }
    td { padding:10px 14px; border:1px solid #999; font-size:15px; vertical-align:top; }
    td.lbl { width:35%; background:#f5f5f5; font-weight:bold; }
    .sign { display:flex; justify-content:space-between; margin-top:60px; }
    .sign div { text-align:center; width:200px; }
    .sign .line { border-top:1px solid #333; padding-top:6px; margin-top:50px; font-size:13px; }
    .no-print { text-align:center; margin-bottom:20px; }
    @media print { .no-print { display:none; } body { margin:0; } }
</style>
</head>
<body>
<div class="no-print"><button onclick="window.print()">Print</button> <button onclick="window.close()">Close</button></div>
<h1>OFFICE OF THE REGISTRAR</h1>
<h1>DEATH CERTIFICATE</h1>
<p class="sub">Certificate No: <strong>{{ $record->certificate_no }}</strong></p>
<table>
    <tr><td class="lbl">Name of Deceased</td><td>{{ $record->deceased_name }}</td></tr>
    <tr><td class="lbl">Sex</td><td>{{ ucfirst($record->gender) }}</td></tr>
    <tr><td class="lbl">Date of Birth</td><td>{{ \Carbon\Carbon::parse($record->date_of_birth)->format('d M Y') }}</td></tr>
    <tr><td class="lbl">Date of Death</td><td>{{ \Carbon\Carbon::parse($record->date_of_death)->format('d M Y') }} @ {{ $record->time_of_death }}</td></tr>
    <tr><td class="lbl">Place of Death</td><td>{{ $record->place_of_death }}</td></tr>
    <tr><td class="lbl">Cause of Death</td><td>{{ $record->cause_of_death }}</td></tr>
    <tr><td class="lbl">Informant</td><td>{{ $record->informant_name }}{{ $record->informant_relation ? ' ('.$record->informant_relation.')' : '' }}</td></tr>
    <tr><td class="lbl">Address</td><td>{{ $record->address }}</td></tr>
    <tr><td class="lbl">Date of Issue</td><td>{{ $record->issues_date ? \Carbon\Carbon::parse($record->issues_date)->format('d M Y') : '—' }}</td></tr>
    <tr><td class="lbl">Registrar</td><td>{{ $record->registrar }}</td></tr>
</table>
<div class="sign">
    <div><div class="line">Registrar</div></div>
    <div><div class="line">Hospital Authority</div></div>
</div>
</body>
</html>
