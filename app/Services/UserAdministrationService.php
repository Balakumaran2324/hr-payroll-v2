<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserAdministrationService
{
    public function save(array $data, ?User $user = null): User
    {
        if ($data['role'] === User::ROLE_EMPLOYEE && (!$user || !$user->employee()->exists())) {
            throw ValidationException::withMessages([
                'role' => 'Create employee logins from the Employees module so a profile is linked.',
            ]);
        }

        if ($user && auth()->id() === $user->id && $data['role'] !== User::ROLE_ADMIN) {
            throw ValidationException::withMessages([
                'role' => 'You cannot remove your own administrator access.',
            ]);
        }

        return DB::transaction(function () use ($data, $user) {
            $user ??= new User();
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);
            if (!empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->forceFill([
                'role' => $data['role'],
                'is_hr' => in_array($data['role'], [User::ROLE_ADMIN, User::ROLE_HR], true),
            ])->save();

            return $user->refresh();
        });
    }
}
