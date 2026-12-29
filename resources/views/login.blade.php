<!doctype html>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>HR Payroll</title>
<style>
:root{--brand:#4f46e5;--ink:#172033;--line:#e6e9f2}*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:radial-gradient(circle at 12% 15%,#e0e7ff,transparent 35%),linear-gradient(135deg,#f7f8fc,#eef1fa);font:15px/1.5 system-ui,sans-serif;color:var(--ink)}
.card{width:min(100%,430px);padding:34px;background:#fff;border:1px solid var(--line);border-radius:20px;box-shadow:0 24px 70px #26346b18}
h2{font-size:28px;letter-spacing:-.7px;margin:0 0 5px}.subtitle{margin:0 0 25px;color:#667085}
label{font-size:13px;font-weight:600;color:#475467}input{width:100%;height:46px;padding:10px 12px;border:1px solid #d5dbea;border-radius:10px;font:inherit;margin-top:6px}
input:focus{outline:3px solid #4f46e522;border-color:var(--brand)}button,.btn{width:100%;min-height:45px;padding:11px 16px;border:0;border-radius:10px;background:var(--brand);color:white;text-decoration:none;text-align:center;font:600 14px system-ui,sans-serif;cursor:pointer}
.google{background:white;color:#263247;border:1px solid #d9deea}.divider{display:flex;align-items:center;gap:12px;margin:18px 0;color:#98a2b3;font-size:12px}.divider:before,.divider:after{content:"";height:1px;background:var(--line);flex:1}
.err{padding:12px;border-radius:9px;background:#fff0ee;color:#9e3427;margin-bottom:16px}
</style>
<div class="card"><h2>HR Payroll</h2><p class="subtitle">Sign in to your workspace</p>
@if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
<form method="post">@csrf
<p><label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label></p>
<p><label>Password<input type="password" name="password" autocomplete="current-password" required></label></p>
<button>Sign in</button></form>
<div class="divider">OR</div>
<a class="btn google" href="{{ route('google') }}">Continue with Google</a></div>
