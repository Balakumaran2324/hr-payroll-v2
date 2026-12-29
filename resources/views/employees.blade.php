@extends('layout')
@section('title', 'Employees')
@section('body')
<div class="card row"><form class="row"><input name="q" value="{{ request('q') }}" placeholder="Search name or code"><button>Search</button></form><a class="btn" href="{{ route('employees.form') }}">+ Add employee</a></div>
<div class="card"><table><tr><th>Code</th><th>Name</th><th>Department</th><th>Designation</th><th>Gross</th><th>Status</th><th></th></tr>
@forelse ($employees as $e)<tr><td>{{ $e->code }}</td><td>{{ $e->user->name }}</td><td>{{ $e->department->name }}</td><td>{{ $e->designation }}</td><td>₹{{ number_format($e->basic + $e->hra + $e->allowance, 2) }}</td><td>{{ $e->active ? 'Active' : 'Inactive' }}</td><td><a href="{{ route('employees.form', $e) }}">Edit</a></td></tr>
@empty<tr><td colspan="7">Add a department first, then your first employee.</td></tr>@endforelse</table>{{ $employees->links() }}</div>
@endsection
