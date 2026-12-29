<?php
namespace App\Http\Controllers;
use App\Models\{Department, Employee, Leave, Payslip};
use App\Http\Requests\ApplyLeaveRequest;
use App\Services\LeaveService;
use Illuminate\Http\Request;

class SelfController extends Controller
{
    private function mine($query)
    {
        $user = auth()->user();
        return $user->isHr() || $user->isAccounts()
            ? $query
            : $query->where('employee_id', $user->employee?->id ?? 0);
    }

    public function dashboard()
    {
        $cards = auth()->user()->isHr()
            ? ['Active employees' => Employee::where('active', true)->count(), 'Departments' => Department::count(),
               'Pending leaves' => Leave::where('status', 'pending')->count(), 'Net pay this month' => '₹'.number_format(Payslip::where('month', now()->format('Y-m'))->sum('net'), 2)]
            : (auth()->user()->isAccounts()
                ? ['Payslips this month' => Payslip::where('month', now()->format('Y-m'))->count(),
                   'Net payroll this month' => '₹'.number_format(Payslip::where('month', now()->format('Y-m'))->sum('net'), 2)]
                : ['My pending leaves' => $this->mine(Leave::query())->where('status', 'pending')->count(), 'My payslips' => $this->mine(Payslip::query())->count()]);
        return view('dashboard', compact('cards'));
    }

    public function leaves() { return view('leaves', ['leaves' => $this->mine(Leave::with('employee.user'))->latest()->paginate(15)]); }

    public function apply(ApplyLeaveRequest $r, LeaveService $service)
    {
        abort_unless($e = $r->user()->employee, 403, 'No employee profile');
        $service->apply($e->id, $r->validated());
        return back()->with('ok', 'Leave applied');
    }

    public function payslips() { return view('payslips', ['payslips' => $this->mine(Payslip::with('employee.user'))->orderByDesc('month')->paginate(20)]); }

    public function payslip(Payslip $payslip)
    {
        abort_unless($this->mine(Payslip::whereKey($payslip->id))->exists(), 403);
        return view('payslip', ['p' => $payslip]);
    }
}
