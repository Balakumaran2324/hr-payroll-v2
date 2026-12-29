@extends('layout')
@section('title', 'Attendance')
@section('body')
<div class="card"><form class="row"><input type="date" name="date" value="{{ $date }}"><button>View</button></form></div>
<form method="post" action="{{ route('attendance.import') }}" enctype="multipart/form-data" class="card row">@csrf<input type="file" name="file" accept=".xlsx,.csv" required><button>Import Excel / CSV</button><span>Columns: code, date (YYYY-MM-DD), status (present/absent/half)</span></form>
<form method="post" class="card">@csrf<input type="hidden" name="date" value="{{ $date }}"><table><tr><th>Employee</th><th>Status</th></tr>
@foreach ($employees as $e)<tr><td>{{ $e->user->name }} ({{ $e->code }})</td><td><select name="status[{{ $e->id }}]"><option value="">Not marked</option>@foreach (['present'=>'Present','absent'=>'Absent','half'=>'Half day'] as $v => $l)<option value="{{ $v }}" @selected(($marked[$e->id] ?? '') === $v)>{{ $l }}</option>@endforeach</select></td></tr>@endforeach
</table><p><button>Save attendance</button></p></form>
@endsection
