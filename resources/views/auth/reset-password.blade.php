<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Change Password — HMS</title>
<style>body{font-family:system-ui;background:#f1f5f9;display:flex;align-items:center;justify-content:center;min-height:100dvh;margin:0}
.card{background:#fff;padding:32px;border-radius:12px;box-shadow:0 4px 20px #0001;max-width:420px;width:100%}
input{width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:6px;margin:6px 0 14px;font-size:15px;box-sizing:border-box}
button{width:100%;padding:12px;background:#2563eb;color:#fff;border:none;border-radius:6px;font-size:15px;cursor:pointer}
.err{background:#fef2f2;color:#b91c1c;padding:10px;border-radius:6px;margin-bottom:12px;font-size:13px}
.muted{color:#64748b;font-size:13px}</style></head><body>
<div class="card">
  <h2 style="margin-top:0">Set New Password</h2>
  @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
  @if(session('error'))<div class="err">{{ session('error') }}</div>@endif
  <p class="muted">Your password must meet the hospital security policy.</p>
  <form method="POST" action="{{ route('password.change.post') }}">
    @csrf
    <label>New Password</label><input type="password" name="password" required minlength="8" autocomplete="new-password">
    <label>Confirm Password</label><input type="password" name="password_confirmation" required autocomplete="new-password">
    <button type="submit">Update Password</button>
  </form>
  <form method="POST" action="{{ route('logout') }}" style="margin-top:10px">@csrf<button style="background:#64748b">Log out</button></form>
</div></body></html>
