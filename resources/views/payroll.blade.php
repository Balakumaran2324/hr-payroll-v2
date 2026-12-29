@extends('layout')
@section('title', 'Payroll')
@section('body')
<div class="card row"><form class="row"><input type="month" name="month" value="{{ $month }}"><button>View</button></form>
<form method="post" action="{{ route('payroll') }}">@csrf<input type="hidden" name="month" value="{{ $month }}"><button>Generate payroll</button></form><a class="btn" href="{{ route('payroll.export', $month) }}">Download CSV</a></div>
<div class="card"><table><tr><th>Employee</th><th>Gross</th><th>LOP</th><th>PF</th><th>ESI</th><th>PT</th><th>TDS</th><th>Net</th></tr>
@forelse ($payslips as $p)<tr><td>{{ $p->employee->user->name }}</td><td>{{ $p->gross }}</td><td>{{ $p->lop }}</td><td>{{ $p->pf }}</td><td>{{ $p->esi }}</td><td>{{ $p->professional_tax }}</td><td>{{ $p->tds }}</td><td><a href="{{ route('payslip', $p) }}">{{ $p->net }}</a></td></tr>
@empty<tr><td colspan="8">Not generated yet</td></tr>@endforelse</table></div>
@endsection
