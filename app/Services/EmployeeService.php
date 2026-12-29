<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EmployeeService
{
    public function save(array $data, ?Employee $employee = null): Employee
    {
        return DB::transaction(function () use ($data, $employee) {
            $user = $employee?->user ?? new User();
            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
            ];

            if (!empty($data['password'])) {
                $userData['password'] = $data['password'];
            }

            $user->fill($userData)->save();

            $employeeData = collect($data)
                ->except('name', 'email', 'password', 'password_confirmation')
                ->all();
            $employeeData['user_id'] = $user->id;

            if ($employee) {
                $employee->update($employeeData);
                return $employee->refresh();
            }

            return Employee::create($employeeData);
        });
    }
}
