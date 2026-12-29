<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        $data = $request->validate([
            'type' => ['nullable', 'in:payroll,attendance,leaves'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $type = $data['type'] ?? 'payroll';
        $month = $data['month'] ?? now()->format('Y-m');
        abort_unless($request->user()->isHr() || $type === 'payroll', 403);

        $rows = match ($type) {
            'attendance' => $reports->attendance($month)->paginate(50)->withQueryString(),
            'leaves' => $reports->leaves($month)->paginate(50)->withQueryString(),
            default => $reports->payroll($month)->paginate(50)->withQueryString(),
        };

        return view('reports', compact('type', 'month', 'rows'));
    }

    public function export(Request $request, ReportService $reports)
    {
        $data = $request->validate([
            'type' => ['required', 'in:payroll,attendance,leaves'],
            'month' => ['required', 'date_format:Y-m'],
        ]);
        $type = $data['type'];
        $month = $data['month'];
        abort_unless($request->user()->isHr() || $type === 'payroll', 403);
        $rows = match ($type) {
            'attendance' => $reports->attendance($month)->get(),
            'leaves' => $reports->leaves($month)->get(),
            default => $reports->payroll($month)->get(),
        };

        return response()->streamDownload(function () use ($rows, $type) {
            $out = fopen('php://output', 'w');
            $safe = static fn ($value) => preg_match('/^[=+\-@]/', (string) $value)
                ? "'".$value
                : $value;

            if ($type === 'attendance') {
                fputcsv($out, ['Date', 'Employee code', 'Employee', 'Department', 'Status']);
                foreach ($rows as $row) {
                    fputcsv($out, array_map($safe, [
                        $row->date,
                        $row->employee->code,
                        $row->employee->user->name,
                        $row->employee->department->name,
                        $row->status,
                    ]));
                }
            } elseif ($type === 'leaves') {
                fputcsv($out, ['Employee code', 'Employee', 'Department', 'From', 'To', 'Type', 'Reason', 'Status']);
                foreach ($rows as $row) {
                    fputcsv($out, array_map($safe, [
                        $row->employee->code,
                        $row->employee->user->name,
                        $row->employee->department->name,
                        $row->from_date,
                        $row->to_date,
                        $row->type,
                        $row->reason,
                        $row->status,
                    ]));
                }
            } else {
                fputcsv($out, ['Employee code', 'Employee', 'Department', 'Gross', 'LOP', 'PF', 'ESI', 'PT', 'TDS', 'Net']);
                foreach ($rows as $row) {
                    fputcsv($out, array_map($safe, [
                        $row->employee->code,
                        $row->employee->user->name,
                        $row->employee->department->name,
                        $row->gross,
                        $row->lop,
                        $row->pf,
                        $row->esi,
                        $row->professional_tax,
                        $row->tds,
                        $row->net,
                    ]));
                }
            }

            fclose($out);
        }, Str::slug($type.'-'.$month).'.csv');
    }
}
