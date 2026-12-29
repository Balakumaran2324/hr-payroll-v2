<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Payslip;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class ReportService
{
    public function payroll(string $month): Builder
    {
        return Payslip::with('employee.user', 'employee.department')
            ->where('month', $month)
            ->orderBy('employee_id');
    }

    public function attendance(string $month): Builder
    {
        return Attendance::with('employee.user', 'employee.department')
            ->whereBetween('date', [$month.'-01', Carbon::createFromFormat('Y-m-d', $month.'-01')->endOfMonth()->toDateString()])
            ->orderBy('date')
            ->orderBy('employee_id');
    }

    public function leaves(string $month): Builder
    {
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m-d', $month.'-01')->endOfMonth()->toDateString();

        return Leave::with('employee.user', 'employee.department')
            ->where('from_date', '<=', $end)
            ->where('to_date', '>=', $start)
            ->orderBy('from_date')
            ->orderBy('employee_id');
    }
}
