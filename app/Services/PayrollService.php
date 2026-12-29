<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Payslip;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function generate(string $month): int
    {
        $start = Carbon::createFromFormat('!Y-m', $month);
        $end = $start->copy()->endOfMonth();
        $days = $start->daysInMonth;

        return DB::transaction(function () use ($month, $start, $end, $days) {
            $employees = Employee::where('active', true)
                ->whereDate('joining_date', '<=', $end)
                ->get();
            $employeeIds = $employees->modelKeys();

            $attendance = Attendance::whereIn('employee_id', $employeeIds)
                ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->get()
                ->groupBy('employee_id');
            $unpaidLeaves = Leave::whereIn('employee_id', $employeeIds)
                ->where('status', 'approved')
                ->where('type', 'unpaid')
                ->where('from_date', '<=', $end->toDateString())
                ->where('to_date', '>=', $start->toDateString())
                ->get()
                ->groupBy('employee_id');

            foreach ($employees as $employee) {
                $lostDays = [];
                foreach ($attendance->get($employee->id, collect()) as $row) {
                    if ($row->status !== 'present') {
                        $date = Carbon::parse($row->date)->toDateString();
                        $lostDays[$date] = $row->status === 'half' ? 0.5 : 1;
                    }
                }

                foreach ($unpaidLeaves->get($employee->id, collect()) as $leave) {
                    $from = Carbon::parse($leave->from_date)->max($start);
                    $to = Carbon::parse($leave->to_date)->min($end);
                    for ($day = $from->copy(); $day <= $to; $day->addDay()) {
                        $lostDays[$day->toDateString()] = 1;
                    }
                }

                for ($day = $start->copy(); $day < Carbon::parse($employee->joining_date); $day->addDay()) {
                    $lostDays[$day->toDateString()] = 1;
                }

                $lopDays = min((float) $days, array_sum($lostDays));
                $gross = (float) $employee->basic + (float) $employee->hra + (float) $employee->allowance;
                $earnedRatio = max(0, ($days - $lopDays) / $days);
                $lop = round($gross * (1 - $earnedRatio), 2);
                $pf = round(min((float) $employee->basic * $earnedRatio, 15000) * 0.12, 2);
                $esi = $gross <= 21000 ? ceil(($gross - $lop) * 0.0075) : 0;
                $professionalTax = $earnedRatio > 0 ? (float) $employee->professional_tax : 0;
                $tds = $earnedRatio > 0 ? (float) $employee->tds : 0;

                Payslip::updateOrCreate(
                    ['employee_id' => $employee->id, 'month' => $month],
                    [
                        'lop_days' => $lopDays,
                        'gross' => $gross,
                        'lop' => $lop,
                        'pf' => $pf,
                        'esi' => $esi,
                        'professional_tax' => $professionalTax,
                        'tds' => $tds,
                        'net' => max(0, round($gross - $lop - $pf - $esi - $professionalTax - $tds, 2)),
                    ]
                );
            }

            return $employees->count();
        });
    }
}
