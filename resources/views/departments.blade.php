@extends('layout')
@section('title', 'Departments')
@section('body')
<div class="card"><form method="post" class="row">@csrf<input name="name" placeholder="Department name" required><button>Add</button></form></div>
<div class="card"><table><tr><th>Name</th><th>Employees</th><th></th></tr>
@foreach ($departments as $d)<tr><td><form method="post" action="{{ route('departments.update', $d) }}" class="row">@csrf @method('put')<input name="name" value="{{ $d->name }}" required><button>Save</button></form></td><td>{{ $d->employees_count }}</td><td><form method="post" action="{{ route('departments.delete', $d) }}" onsubmit="return confirm('Delete?')">@csrf @method('delete')<button>Delete</button></form></td></tr>@endforeach
</table></div>
@endsection
