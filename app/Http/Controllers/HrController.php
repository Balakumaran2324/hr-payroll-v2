<?php
namespace App\Http\Controllers;
use App\Models\{Attendance, Department, Employee, Leave, Payslip};
use App\Http\Requests\{DecideLeaveRequest, DepartmentRequest, GeneratePayrollRequest, MarkAttendanceRequest, SaveEmployeeRequest};
use App\Services\{AttendanceService, DepartmentService, EmployeeService, LeaveService, PayrollService};
use Illuminate\Http\Request;

class HrController extends Controller
{
    public function departments() { return view('departments', ['departments' => Department::withCount('employees')->get()]); }

    public function addDepartment(DepartmentRequest $r, DepartmentService $service)
    {
        $service->create($r->validated());
        return back()->with('ok', 'Department added');
    }

    public function updateDepartment(DepartmentRequest $r, Department $department, DepartmentService $service)
    {
        $service->update($department, $r->validated());
        return back()->with('ok', 'Department updated');
    }

    public function deleteDepartment(Department $department, DepartmentService $service)
    {
        $service->delete($department);
        return back()->with('ok', 'Deleted');
    }

    public function employees(Request $r)
    {
        $q = $r->string('q');
        $employees = Employee::with('user', 'department')->when($q->isNotEmpty(), fn ($x) => $x->where('code', 'like', "%$q%")->orWhereRelation('user', 'name', 'like', "%$q%"))->paginate(15)->withQueryString();
        return view('employees', compact('employees'));
    }

    public function form(?Employee $employee = null)
    {
        $employee ??= new Employee(['active' => true]);
        $employee->load('user', 'documents');
        return view('employee', ['e' => $employee, 'departments' => Department::all(), 'companies' => \App\Models\Company::all()]);
    }

    public function save(SaveEmployeeRequest $r, EmployeeService $service, ?Employee $employee = null)
    {
        $service->save($r->validated(), $employee);
        return redirect()->route('employees')->with('ok', 'Employee saved');
    }

    public function attendance(Request $r)
    {
        $date = $r->date('date')?->toDateString() ?? today()->toDateString();
        return view('attendance', ['date' => $date, 'employees' => Employee::with('user')->where('active', true)->get(),
            'marked' => Attendance::whereDate('date', $date)->pluck('status', 'employee_id')]);
    }

    public function mark(MarkAttendanceRequest $r, AttendanceService $service)
    {
        $service->mark($r->validated('date'), $r->validated('status'));
        return back()->with('ok', 'Attendance saved');
    }

    public function decide(DecideLeaveRequest $r, Leave $leave, LeaveService $service)
    {
        $service->decide($leave, $r->validated('status'));
        return back()->with('ok', 'Leave '.$leave->status);
    }

    public function payroll(Request $r)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', $r->query('month', '')) ? $r->query('month') : now()->format('Y-m');
        return view('payroll', ['month' => $month, 'payslips' => Payslip::with('employee.user')->where('month', $month)->get()]);
    }

    public function run(GeneratePayrollRequest $r, PayrollService $service)
    {
        $month = $r->validated('month');
        $service->generate($month);
        return redirect()->route('payroll', ['month' => $month])->with('ok', 'Payroll generated');
    }

    public function export(string $month)
    {
        // Prefix formula characters so Excel does not execute them
        $safe = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v;
        return response()->streamDownload(function () use ($month, $safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Code', 'Name', 'Gross', 'LOP', 'PF', 'ESI', 'PT', 'TDS', 'Net']);
            foreach (Payslip::with('employee.user')->where('month', $month)->get() as $p) {
                fputcsv($out, array_map($safe, [$p->employee->code, $p->employee->user->name, $p->gross, $p->lop, $p->pf, $p->esi, $p->professional_tax, $p->tds, $p->net]));
            }
            fclose($out);
        }, "payroll-$month.csv");
    }
}
