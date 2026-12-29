<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function mark(string $date, array $statuses): int
    {
        foreach (array_keys($statuses) as $employeeId) {
            if (filter_var($employeeId, FILTER_VALIDATE_INT) === false) {
                throw ValidationException::withMessages([
                    'status' => 'Attendance includes an invalid employee identifier.',
                ]);
            }
        }

        $employeeIds = array_map('intval', array_keys($statuses));
        $existingIds = Employee::whereIn('id', $employeeIds)->pluck('id')->all();
        $unknownIds = array_diff($employeeIds, $existingIds);
        if ($unknownIds) {
            throw ValidationException::withMessages([
                'status' => 'Attendance includes an employee that does not exist.',
            ]);
        }

        $records = [];
        foreach ($statuses as $employeeId => $status) {
            if ($status === null || $status === '') {
                continue;
            }
            $records[] = [
                'employee_id' => (int) $employeeId,
                'date' => $date,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        return DB::transaction(function () use ($records) {
            if ($records) {
                Attendance::upsert($records, ['employee_id', 'date'], ['status', 'updated_at']);
            }
            return count($records);
        });
    }

    public function import(array $rows): array
    {
        $employeeIds = Employee::pluck('id', 'code');
        $records = [];
        $skipped = [];

        foreach (array_slice($rows, 1) as $index => $row) {
            [$code, $rawDate, $rawStatus] = array_pad($row, 3, null);
            $code = trim((string) $code);
            $status = strtolower(trim((string) $rawStatus));

            try {
                $date = is_numeric($rawDate)
                    ? Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate))
                    : Carbon::createFromFormat('!Y-m-d', trim((string) $rawDate));
            } catch (\Exception) {
                $date = null;
            }

            $validDate = $date
                && $date->format('Y-m-d') === (is_numeric($rawDate) ? $date->toDateString() : trim((string) $rawDate))
                && !$date->isFuture();
            $employeeId = $employeeIds->get($code);

            if (!$employeeId || !$validDate || !in_array($status, ['present', 'absent', 'half'], true)) {
                $skipped[] = $index + 2;
                continue;
            }

            $record = [
                'employee_id' => $employeeId,
                'date' => $date->toDateString(),
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $records[$employeeId.'|'.$date->toDateString()] = $record;
        }

        DB::transaction(function () use ($records) {
            if ($records) {
                Attendance::upsert(array_values($records), ['employee_id', 'date'], ['status', 'updated_at']);
            }
        });

        return ['saved' => count($records), 'skipped' => $skipped];
    }
}
