@extends('layout')
@section('title', 'Payslips')
@section('body')
<div class="card"><table><tr><th>Month</th><th>Employee</th><th>Net pay</th></tr>
@forelse ($payslips as $p)<tr><td>{{ $p->month }}</td><td>{{ $p->employee->user->name }}</td><td><a href="{{ route('payslip', $p) }}">₹{{ $p->net }}</a></td></tr>@empty<tr><td colspan="3">No payslips</td></tr>@endforelse</table>{{ $payslips->links() }}</div>
@endsection
