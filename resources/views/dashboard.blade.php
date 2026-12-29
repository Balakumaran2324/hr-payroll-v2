@extends('layout')
@section('title', 'Dashboard')
@section('body')
<div class="grid">@foreach ($cards as $k => $v)<div class="card">{{ $k }}<b class="n">{{ $v }}</b></div>@endforeach</div>
<div class="card"><h3>Change password</h3><form method="post" action="{{ route('password') }}" class="row">@csrf
<input type="password" name="current" placeholder="Current" required><input type="password" name="password" placeholder="New (8+)" required><input type="password" name="password_confirmation" placeholder="Confirm" required><button>Change</button></form></div>
@endsection
