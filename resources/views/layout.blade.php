<!doctype html>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>HR Payroll</title>
<style>
:root{--brand:#4f46e5;--ink:#172033;--muted:#667085;--line:#e6e9f2;--surface:#fff;--canvas:#f5f7fc}
*{box-sizing:border-box}body{margin:0;font:15px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--canvas);color:var(--ink)}
aside{position:fixed;inset:0 auto 0 0;width:248px;background:linear-gradient(180deg,#171b3d,#24285c);padding:24px 16px;display:flex;flex-direction:column;z-index:5}
aside b{color:#fff;font-size:20px;letter-spacing:-.4px;display:block;padding:2px 12px 24px}
aside a{display:flex;align-items:center;color:#c4c9e6;text-decoration:none;padding:11px 13px;border-radius:10px;margin:2px 0;transition:.18s}
aside a.on,aside a:hover{background:#ffffff18;color:#fff}
aside form{margin-top:auto}aside form button{width:100%;background:#ffffff12!important}
main{margin-left:248px;padding:34px clamp(18px,4vw,54px);max-width:1700px}
h2{font-size:27px;line-height:1.2;letter-spacing:-.6px;margin:0 0 24px}h3{margin:0 0 14px;font-size:17px}
.card{background:var(--surface);border:1px solid #edf0f6;border-radius:16px;padding:22px;margin-bottom:20px;box-shadow:0 8px 24px #17203308;overflow-x:auto}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px}.card b.n{display:block;font-size:30px;color:var(--brand);margin-top:8px;letter-spacing:-.7px}
table{width:100%;border-collapse:collapse;min-width:540px}th,td{text-align:left;padding:12px 13px;border-bottom:1px solid var(--line);vertical-align:middle}
th{font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:650}tbody tr:hover{background:#fafbff}td form{margin:0}
input,select{width:100%;min-height:42px;padding:9px 12px;border:1px solid #d9deea;border-radius:9px;background:#fff;color:var(--ink);font:inherit}
input:focus,select:focus{outline:3px solid #4f46e522;border-color:var(--brand)}label{display:grid;gap:6px;font-size:13px;color:#475467}
button,.btn{background:var(--brand);color:#fff;border:0;border-radius:9px;padding:10px 16px;cursor:pointer;text-decoration:none;font:600 14px/1.4 system-ui,sans-serif;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;transition:.15s}
button:hover,.btn:hover{background:#3e36cb;color:#fff;transform:translateY(-1px)}button:disabled{opacity:.55;cursor:not-allowed;transform:none}
.row{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.row input,.row select{width:auto}.ok,.err{padding:13px 15px;border-radius:10px;margin-bottom:16px;background:#e7f8ee;border:1px solid #b9ebcb;color:#17663a}.err{background:#fff0ee;border-color:#ffd0c9;color:#9e3427}
.pagination{display:flex;gap:8px;list-style:none;padding:0;margin:18px 0 0}nav .d-sm-none,nav p{display:none}
a{color:#4338ca}.row>label{min-width:160px}
@media(max-width:800px){aside{position:static;width:auto;padding:14px;display:block}aside b{padding:4px 8px 12px}aside a{display:inline-flex;padding:8px 10px}aside form{margin-top:8px;max-width:140px}main{margin:0;padding:20px 14px}h2{font-size:23px}}
@media(max-width:500px){.card{padding:16px;border-radius:13px}.grid{grid-template-columns:1fr}.row{align-items:stretch}.row input,.row select{width:100%}}
@media print{aside,.noprint,button{display:none!important}main{margin:0;padding:0}.card{box-shadow:none;border:0}}
</style>
<aside><b>HR Payroll</b>
@foreach (auth()->user()->isAdmin() || auth()->user()->isHr() ? array_merge(['dashboard'=>'Dashboard'], auth()->user()->isAdmin() ? ['users'=>'User access'] : [], ['companies'=>'Companies','departments'=>'Departments','employees'=>'Employees','attendance'=>'Attendance','leaves'=>'Leaves','payroll'=>'Payroll','payslips'=>'Payslips','reports'=>'Reports'], auth()->user()->isAccounts() ? ['payments'=>'Payments'] : []) : (auth()->user()->isAccounts() ? ['dashboard'=>'Dashboard','payroll'=>'Payroll','payslips'=>'Payslips','reports'=>'Reports','payments'=>'Payments'] : ['dashboard'=>'Dashboard','leaves'=>'My leaves','payslips'=>'My payslips','my-documents'=>'My documents']) as $route => $label)
<a href="{{ route($route) }}" @class(['on' => request()->routeIs($route.'*')])>{{ $label }}</a>
@endforeach
<form method="post" action="{{ route('logout') }}">@csrf<button style="margin-top:16px;width:100%">Logout</button></form></aside>
<main><h2>@yield('title')</h2><div class="row" style="margin-bottom:12px"><span class="btn" style="opacity:.85">{{ ucfirst(auth()->user()->role) }}</span></div>
@if (session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
@if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
@yield('body')</main>
