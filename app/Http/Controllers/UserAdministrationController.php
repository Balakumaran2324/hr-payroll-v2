<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManageUserRequest;
use App\Models\User;
use App\Services\UserAdministrationService;

class UserAdministrationController extends Controller
{
    public function index()
    {
        return view('users', ['users' => User::with('employee')->orderBy('name')->paginate(20)]);
    }

    public function store(ManageUserRequest $request, UserAdministrationService $service)
    {
        $service->save($request->validated());
        return back()->with('ok', 'User account created');
    }

    public function update(ManageUserRequest $request, User $user, UserAdministrationService $service)
    {
        $service->save($request->validated(), $user);
        return back()->with('ok', 'User account updated');
    }
}
