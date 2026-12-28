@extends('layouts.app')
@section('title', 'System Settings')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
  <h2 style="margin:0">System Settings</h2>
  <a class="btn" href="{{ route('admin.dashboard') }}">← Admin</a>
</div>
@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif

<form method="POST" action="{{ route('admin.settings.save') }}">
@csrf
<div class="card" style="margin-bottom:16px">
  <h3>Hospital Profile</h3>
  <div class="form-grid">
    <div><label>Name</label><input type="text" name="settings[hospital][name]" value="{{ $s('name','Rahat Anwar Hospital') }}"></div>
    <div><label>License No.</label><input type="text" name="settings[hospital][license_no]" value="{{ $s('license_no','') }}"></div>
    <div><label>Address</label><input type="text" name="settings[hospital][address]" value="{{ $s('address','') }}"></div>
    <div><label>Phone</label><input type="text" name="settings[hospital][phone]" value="{{ $s('phone','') }}"></div>
    <div><label>Email</label><input type="text" name="settings[hospital][email]" value="{{ $s('email','') }}"></div>
    <div><label>Logo URL</label><input type="text" name="settings[hospital][logo]" value="{{ $s('logo','') }}"></div>
  </div>
</div>

<div class="card" style="margin-bottom:16px">
  <h3>Finance &amp; SMS/Email Gateways</h3>
  <div class="form-grid">
    <div><label>Currency</label><input type="text" name="settings[finance][currency]" value="{{ $s('currency','BDT') }}"></div>
    <div><label>Tax %</label><input type="number" step="0.01" name="settings[finance][tax_percent]" value="{{ $s('tax_percent','0') }}"></div>
    <div><label>Financial year start</label><input type="text" name="settings[finance][fy_start]" value="{{ $s('fy_start','01-01') }}" placeholder="MM-DD"></div>
    <div><label>SMS gateway URL</label><input type="text" name="settings[integrations][sms_gateway]" value="{{ $s('sms_gateway','') }}"></div>
    <div><label>SMS API key</label><input type="text" name="settings[integrations][sms_api_key]" value="{{ $s('sms_api_key','') }}"></div>
    <div><label>SMTP host</label><input type="text" name="settings[integrations][smtp_host]" value="{{ $s('smtp_host','') }}"></div>
    <div><label>SMTP port</label><input type="number" name="settings[integrations][smtp_port]" value="{{ $s('smtp_port','587') }}"></div>
    <div><label>SMTP user</label><input type="text" name="settings[integrations][smtp_user]" value="{{ $s('smtp_user','') }}"></div>
    <div><label>SMTP password</label><input type="password" name="settings[integrations][smtp_password]" value="{{ $s('smtp_password','') }}"></div>
    <div><label>Backup cloud (s3 bucket)</label><input type="text" name="settings[backup][s3_bucket]" value="{{ $s('s3_bucket','') }}"></div>
  </div>
</div>

<div class="card" style="margin-bottom:16px">
  <h3>SMS / Push Providers</h3>
  <div class="grid">
    <div><label>SMS provider</label><select name="settings[sms][provider]"><option value="log" @selected($g('sms.provider','log')==='log')>Log only (simulated)</option><option value="http" @selected($g('sms.provider')==='http')>HTTP gateway (local BD)</option><option value="twilio" @selected($g('sms.provider')==='twilio')>Twilio</option></select></div>
    <div><label>SMS API URL</label><input type="text" name="settings[sms][api_url]" value="{{ $g('sms.api_url','') }}" placeholder="https://sms.example.com/api/send"></div>
    <div><label>SMS API key</label><input type="text" name="settings[sms][api_key]" value="{{ $g('sms.api_key','') }}"></div>
    <div><label>Sender ID</label><input type="text" name="settings[sms][sender_id]" value="{{ $g('sms.sender_id','') }}"></div>
    <div><label>Push provider</label><select name="settings[push][provider]"><option value="log" @selected($g('push.provider','log')==='log')>Log only</option><option value="fcm" @selected($g('push.provider')==='fcm')>Firebase FCM</option></select></div>
    <div><label>FCM credentials path</label><input type="text" name="settings[push][fcm_credentials]" value="{{ $g('push.fcm_credentials','') }}" placeholder="/path/to/service-account.json"></div>
  </div>
  <p class="muted" style="font-size:12px">HTTP gateway default request: <code>GET {api_url}?api_key=&amp;sender_id=&amp;to=&amp;message=</code> — override body via <code>sms.payload_template</code> (JSON with {'{to}'}, {'{message}'}, {'{api_key}'}, {'{sender_id}'}).</p>
</div>

<div class="card" style="margin-bottom:16px">
  <h3>Payment Gateways (sandbox/live)</h3>
  <div class="grid">
    <div><label>bKash user</label><input type="text" name="settings[bkash][username]" value="{{ $g('bkash.username','') }}"></div>
    <div><label>bKash password</label><input type="password" name="settings[bkash][password]" value="{{ $g('bkash.password','') }}"></div>
    <div><label>bKash app key</label><input type="text" name="settings[bkash][app_key]" value="{{ $g('bkash.app_key','') }}"></div>
    <div><label>bKash app secret</label><input type="password" name="settings[bkash][app_secret]" value="{{ $g('bkash.app_secret','') }}"></div>
    <div><label>bKash sandbox?</label><select name="settings[bkash][sandbox]"><option value="1" @selected($g('bkash.sandbox','1')==='1')>Yes</option><option value="0" @selected($g('bkash.sandbox')==='0')>No (live)</option></select></div>
    <div><label>Nagad merchant ID</label><input type="text" name="settings[nagad][merchant_id]" value="{{ $g('nagad.merchant_id','') }}"></div>
    <div><label>Nagad API key (public)</label><input type="text" name="settings[nagad][api_key]" value="{{ $g('nagad.api_key','') }}"></div>
    <div><label>Nagad private key path</label><input type="text" name="settings[nagad][private_key]" value="{{ $g('nagad.private_key','') }}"></div>
    <div><label>Nagad public key PEM</label><textarea name="settings[nagad][public_key_pem]" rows="2" placeholder="-----BEGIN PUBLIC KEY-----">{{ $g('nagad.public_key_pem','') }}</textarea></div>
    <div><label>SSLCommerz store ID</label><input type="text" name="settings[sslcommerz][store_id]" value="{{ $g('sslcommerz.store_id','') }}"></div>
    <div><label>SSLCommerz store password</label><input type="password" name="settings[sslcommerz][store_password]" value="{{ $g('sslcommerz.store_password','') }}"></div>
    <div><label>SSLCommerz sandbox?</label><select name="settings[sslcommerz][sandbox]"><option value="1" @selected($g('sslcommerz.sandbox','1')==='1')>Yes</option><option value="0" @selected($g('sslcommerz.sandbox')==='0')>No (live)</option></select></div>
  </div>
  <p class="muted" style="font-size:12px">Empty credentials → payments run in <b>simulated</b> mode (instant approval, still recorded in <code>payment_transactions</code>). Fill credentials to activate real sandbox checkout redirects.</p>
</div>
<button class="btn primary" style="margin-bottom:20px">Save All Settings</button>
</form>

<div class="card" style="margin-bottom:16px">
  <h3>Branches / Locations</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Code</th><th>Address</th><th>Phone</th><th>Type</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach($branches as $b)
    <tr>
      <form method="POST" action="{{ route('admin.branches.update', $b) }}">@csrf @method('PUT')
      <td><input type="text" name="name" value="{{ $b->name }}"></td>
      <td><input type="text" name="code" value="{{ $b->code }}" style="width:70px"></td>
      <td><input type="text" name="address" value="{{ $b->address }}"></td>
      <td><input type="text" name="phone" value="{{ $b->phone }}" style="width:110px"></td>
      <td>{!! $b->is_headquarter ? '<span class="badge blue">HQ</span>' : '<span class="badge gray">branch</span>' !!}</td>
      <td><select name="status"><option value="active" {{ $b->status==='active'?'selected':'' }}>active</option><option value="inactive" {{ $b->status==='inactive'?'selected':'' }}>inactive</option></select></td>
      <td><button class="btn small">Save</button></td>
      </form>
      <td>
        @unless($b->is_headquarter)
        <form method="POST" action="{{ route('admin.branches.destroy', $b) }}" onsubmit="return confirm('Delete branch?')">@csrf @method('DELETE')
          <button class="btn small danger">✕</button></form>
        @endunless
      </td>
    </tr>
    @endforeach
    </tbody></table></div>
  <form method="POST" action="{{ route('admin.branches.store') }}" class="form-grid" style="margin-top:10px">@csrf
    <div><label>New branch name</label><input type="text" name="name" required></div>
    <div><label>Code</label><input type="text" name="code"></div>
    <div><label>Address</label><input type="text" name="address"></div>
    <div><label>Phone</label><input type="text" name="phone"></div>
    <div style="align-self:end"><button class="btn">Add Branch</button></div>
  </form>
</div>

<div class="card">
  <h3>Notification Templates</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>Event</th><th>Channel</th><th>Subject</th><th>Body</th><th></th></tr></thead>
    <tbody>
    @foreach($templates as $t)
    <tr>
      <td>{{ $t->event }}</td><td><span class="badge {{ $t->channel==='sms'?'blue':'green' }}">{{ $t->channel }}</span></td>
      <td class="muted">{{ $t->subject ?: '—' }}</td>
      <td class="muted" style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $t->body }}</td>
      <td><form method="POST" action="{{ route('admin.templates.destroy', $t) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn small danger">✕</button></form></td>
    </tr>
    @endforeach
    </tbody></table></div>
  <form method="POST" action="{{ route('admin.templates.save') }}" class="form-grid" style="margin-top:10px">@csrf
    <div><label>Event</label><select name="event">@foreach($events as $e)<option>{{ $e }}</option>@endforeach</select></div>
    <div><label>Channel</label><select name="channel"><option value="sms">SMS</option><option value="email">Email</option></select></div>
    <div><label>Subject (email)</label><input type="text" name="subject"></div>
    <div class="full"><label>Body — use {name}, {phone}, {date}, {details}</label><textarea name="body" rows="2" required placeholder="Dear {name}, your appointment is on {date}."></textarea></div>
    <div><button class="btn">Save Template</button></div>
  </form>
</div>
@endsection
