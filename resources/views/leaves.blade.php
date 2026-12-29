@extends('layout')
@section('title', 'Leaves')
@section('body')
@if (auth()->user()->employee)<form method="post" action="{{ route('leaves') }}" class="card row">@csrf
<input type="date" name="from_date" min="{{ today()->toDateString() }}" value="{{ old('from_date') }}" required>
<input type="date" name="to_date" min="{{ today()->toDateString() }}" value="{{ old('to_date') }}" required>
<select name="type"><option value="paid" @selected(old('type', 'paid') === 'paid')>Paid</option><option value="unpaid" @selected(old('type') === 'unpaid')>Unpaid</option></select>
<input name="reason" placeholder="Reason (minimum 5 characters)" minlength="5" maxlength="200" value="{{ old('reason') }}" required>
<button>Apply</button></form>@endif
<div class="card"><table><tr><th>Employee</th><th>Dates</th><th>Type</th><th>Reason</th><th>Status</th></tr>
@forelse ($leaves as $l)<tr><td>{{ $l->employee->user->name }}</td><td>{{ $l->from_date }} to {{ $l->to_date }}</td><td>{{ $l->type }}</td><td>{{ $l->reason }}</td><td>{{ $l->status }}
@if (auth()->user()->isHr() && $l->status === 'pending')<form method="post" action="{{ route('leaves.decide', $l) }}" class="row">@csrf<button name="status" value="approved">Approve</button><button name="status" value="rejected">Reject</button></form>@endif</td></tr>
@empty<tr><td colspan="5">No leaves</td></tr>@endforelse</table>{{ $leaves->links() }}</div>
@endsection
