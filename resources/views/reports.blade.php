@extends('layout')
@section('title', 'Reports')
@section('body')
<div class="card">
    <form method="get" action="{{ route('reports') }}" class="row">
        <label>Report
            <select name="type">
                <option value="payroll" @selected($type === 'payroll')>Payroll</option>
                @if (auth()->user()->isHr())
                    <option value="attendance" @selected($type === 'attendance')>Attendance</option>
                    <option value="leaves" @selected($type === 'leaves')>Leaves</option>
                @endif
            </select>
        </label>
        <label>Month <input type="month" name="month" value="{{ $month }}" required></label>
        <button>View report</button>
        <a class="btn" href="{{ route('reports.export', ['type' => $type, 'month' => $month]) }}">Download CSV</a>
    </form>
</div>
<div class="card">
    @if ($type === 'attendance')
        <table><thead><tr><th>Date</th><th>Code</th><th>Employee</th><th>Department</th><th>Status</th></tr></thead><tbody>
        @forelse ($rows as $row)<tr><td>{{ $row->date }}</td><td>{{ $row->employee->code }}</td><td>{{ $row->employee->user->name }}</td><td>{{ $row->employee->department->name }}</td><td>{{ ucfirst($row->status) }}</td></tr>
        @empty<tr><td colspan="5">No attendance records for this month.</td></tr>@endforelse
        </tbody></table>
    @elseif ($type === 'leaves')
        <table><thead><tr><th>Code</th><th>Employee</th><th>Department</th><th>Dates</th><th>Type</th><th>Status</th></tr></thead><tbody>
        @forelse ($rows as $row)<tr><td>{{ $row->employee->code }}</td><td>{{ $row->employee->user->name }}</td><td>{{ $row->employee->department->name }}</td><td>{{ $row->from_date }} – {{ $row->to_date }}</td><td>{{ ucfirst($row->type) }}</td><td>{{ ucfirst($row->status) }}</td></tr>
        @empty<tr><td colspan="6">No leave records for this month.</td></tr>@endforelse
        </tbody></table>
    @else
        <table><thead><tr><th>Code</th><th>Employee</th><th>Department</th><th>Gross</th><th>LOP</th><th>PF</th><th>ESI</th><th>PT</th><th>TDS</th><th>Net</th></tr></thead><tbody>
        @forelse ($rows as $row)<tr><td>{{ $row->employee->code }}</td><td>{{ $row->employee->user->name }}</td><td>{{ $row->employee->department->name }}</td><td>₹{{ number_format($row->gross, 2) }}</td><td>₹{{ number_format($row->lop, 2) }}</td><td>₹{{ number_format($row->pf, 2) }}</td><td>₹{{ number_format($row->esi, 2) }}</td><td>₹{{ number_format($row->professional_tax, 2) }}</td><td>₹{{ number_format($row->tds, 2) }}</td><td>₹{{ number_format($row->net, 2) }}</td></tr>
        @empty<tr><td colspan="10">Payroll has not been generated for this month.</td></tr>@endforelse
        </tbody></table>
    @endif
    {{ $rows->links() }}
</div>
@endsection
