@extends('layout')
@section('title', 'Companies')
@section('body')
<div class="card"><form method="post" class="row">@csrf<input name="name" placeholder="Company name" required><input type="email" name="email" placeholder="Email"><input name="address" placeholder="Address"><input name="gst" placeholder="GSTIN (15)"><button>Add</button></form></div>
<div class="card"><table><tr><th>Name</th><th>Email</th><th>Address</th><th>GST</th><th></th></tr>
@foreach ($companies as $c)<tr><td colspan="4"><form method="post" action="{{ route('companies.update', $c) }}" class="row">@csrf @method('put')<input name="name" value="{{ $c->name }}" required><input type="email" name="email" value="{{ $c->email }}"><input name="address" value="{{ $c->address }}"><input name="gst" value="{{ $c->gst }}" maxlength="15"><button>Save</button></form></td><td><form method="post" action="{{ route('companies.delete', $c) }}" onsubmit="return confirm('Delete?')">@csrf @method('delete')<button>Delete</button></form></td></tr>@endforeach
</table></div>
@endsection
