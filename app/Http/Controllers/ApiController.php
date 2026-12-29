<?php
namespace App\Http\Controllers;
use App\Models\{Company, Department, Employee, Leave, Payslip, User};
use App\Http\Requests\{ApplyLeaveRequest, DecideLeaveRequest, DepartmentRequest};
use App\Services\{DepartmentService, LeaveService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ApiController extends Controller
{
    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required']);
        $u = User::where('email', $d['email'])->first();
        if (!$u || !Hash::check($d['password'], $u->password)) return response()->json(['message' => 'Invalid credentials'], 401);
        $token = Str::random(60);
        $u->forceFill(['api_token' => hash('sha256', $token), 'api_token_expires_at' => now()->addDay()])->save();
        return ['token' => $token];
    }

    public function logout(Request $r)
    {
        $r->user()->forceFill(['api_token' => null])->save();
        return response()->noContent();
    }

    public function employees() { return Employee::with('user:id,name,email', 'department:id,name', 'company:id,name')->paginate(15); }
    public function employee(Employee $employee) { return $employee->load('user:id,name,email', 'department:id,name', 'company:id,name'); }

    // HR sees all payslips, an employee only their own
    public function payslips(Request $r)
    {
        $u = $r->user();
        return Payslip::when(!$u->isHr() && !$u->isAccounts(), fn ($q) => $q->where('employee_id', $u->employee?->id ?? 0))->orderByDesc('month')->paginate(15);
    }

    public function companies() { return Company::paginate(15); }
    public function departments() { return Department::withCount('employees')->paginate(15); }

    public function addDepartment(DepartmentRequest $r, DepartmentService $service)
    {
        return response()->json($service->create($r->validated()), 201);
    }

    public function updateDepartment(DepartmentRequest $r, Department $department, DepartmentService $service)
    {
        return response()->json($service->update($department, $r->validated()));
    }

    public function deleteDepartment(Department $department, DepartmentService $service)
    {
        $service->delete($department);
        return response()->noContent();
    }

    public function leaves(Request $r)
    {
        $u = $r->user();
        return Leave::when(!$u->isHr(), fn ($q) => $q->where('employee_id', $u->employee?->id ?? 0))->latest()->paginate(15);
    }

    public function applyLeave(ApplyLeaveRequest $r, LeaveService $service)
    {
        abort_unless($e = $r->user()->employee, 403, 'No employee profile');
        return response()->json($service->apply($e->id, $r->validated()), 201);
    }

    public function decideLeave(DecideLeaveRequest $r, Leave $leave, LeaveService $service)
    {
        return response()->json($service->decide($leave, $r->validated('status')));
    }
}
