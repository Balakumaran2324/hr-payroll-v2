@extends('layout')
@section('title', 'User access')
@section('body')
<div class="card">
    <h3>Create staff login</h3>
    <form method="post" action="{{ route('users.store') }}" class="grid">
        @csrf
        <label>Name <input name="name" value="{{ old('name') }}" required maxlength="100"></label>
        <label>Email <input type="email" name="email" value="{{ old('email') }}" required maxlength="150"></label>
        <label>Role
            <select name="role" required>
                @foreach (['admin'=>'Admin','hr'=>'HR','accounts'=>'Accounts'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', 'employee') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Initial password <input type="password" name="password" minlength="8" required></label>
        <div><button>Create login</button></div>
    </form>
</div>
<div class="card">
    <h3>Existing accounts</h3>
    <table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Change role / password</th></tr></thead><tbody>
    @foreach ($users as $user)
        <tr>
            <td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ ucfirst($user->role) }}</td>
            <td>
                <form method="post" action="{{ route('users.update', $user) }}" class="row">
                    @csrf @method('put')
                    <input type="hidden" name="name" value="{{ $user->name }}">
                    <input type="hidden" name="email" value="{{ $user->email }}">
                    <select name="role" aria-label="Role for {{ $user->name }}">
                        @foreach ($user->employee ? ['admin'=>'Admin','hr'=>'HR','accounts'=>'Accounts','employee'=>'Employee'] : ['admin'=>'Admin','hr'=>'HR','accounts'=>'Accounts'] as $value => $label)
                            <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="password" name="password" placeholder="New password (optional)" minlength="8">
                    <button>Save</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody></table>
    {{ $users->links() }}
</div>
@endsection
