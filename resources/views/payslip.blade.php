@extends('layout')
@section('title', 'Payslip')
@section('body')
<div class="card"><h3>{{ $p->employee->user->name }} ({{ $p->employee->code }}) : {{ $p->month }}</h3><table>
@foreach (['Gross'=>$p->gross, 'LOP days'=>$p->lop_days, 'Loss of pay'=>$p->lop, 'PF'=>$p->pf, 'ESI'=>$p->esi, 'Professional tax'=>$p->professional_tax, 'TDS'=>$p->tds, 'Net pay'=>$p->net] as $k => $v)<tr><th>{{ $k }}</th><td>{{ $v }}</td></tr>@endforeach
</table></div><button class="noprint" onclick="print()">Print / Save PDF</button>
@endsection
