<?php

namespace App\Services;

use App\Models\Leave;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function apply(int $employeeId, array $data): Leave
    {
        return DB::transaction(function () use ($employeeId, $data) {
            Employee::whereKey($employeeId)->lockForUpdate()->firstOrFail();

            if (Leave::overlapping($employeeId, $data['from_date'], $data['to_date'])->exists()) {
                throw ValidationException::withMessages([
                    'from_date' => 'The selected dates overlap with a pending or approved leave.',
                ]);
            }

            return Leave::create($data + [
                'employee_id' => $employeeId,
                'status' => 'pending',
            ]);
        });
    }

    public function decide(Leave $leave, string $status): Leave
    {
        if ($leave->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Only pending leaves can be approved or rejected.',
            ]);
        }

        return DB::transaction(function () use ($leave, $status) {
            Employee::whereKey($leave->employee_id)->lockForUpdate()->firstOrFail();
            $leave->refresh();
            if ($leave->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending leaves can be approved or rejected.',
                ]);
            }

            if ($status === 'approved' && Leave::overlapping(
                $leave->employee_id,
                $leave->from_date,
                $leave->to_date
            )->where('id', '<>', $leave->id)->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'This leave overlaps another pending or approved leave.',
                ]);
            }

            $leave->update(['status' => $status]);
            return $leave->refresh();
        });
    }
}
