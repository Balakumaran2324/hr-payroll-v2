<?php
namespace Database\Seeders;
use App\Models\{Attendance, Company, Department, Employee, Leave, User};
use App\Services\PayrollService;

// Sample data for local testing only
class DemoSeeder extends \Illuminate\Database\Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) { $this->command->error('Demo data is only for local'); return; }
        $hr = User::firstOrNew(['email' => 'hr@demo.test']);
        $hr->fill(['name' => 'Demo HR', 'password' => 'Demo@12345'])
            ->forceFill(['is_hr' => true, 'role' => User::ROLE_HR])
            ->save();
        $accounts = User::firstOrNew(['email' => 'accounts@demo.test']);
        $accounts->fill(['name' => 'Demo Accounts', 'password' => 'Demo@12345'])
            ->forceFill(['is_hr' => false, 'role' => User::ROLE_ACCOUNTS])
            ->save();
        $company = Company::firstOrCreate(['name' => 'Demo Tech Pvt Ltd'], ['email' => 'info@demo.test', 'address' => 'Chennai']);
        $depts = collect(['IT', 'HR', 'Accounts', 'Sales'])->map(fn ($n) => Department::firstOrCreate(['name' => $n]));
        $names = ['Arun', 'Priya', 'Karthik', 'Divya', 'Suresh', 'Meena', 'Vijay', 'Lakshmi'];
        foreach ($names as $i => $name) {
            $user = User::firstOrCreate(['email' => strtolower($name).'@demo.test'], ['name' => $name, 'password' => 'Demo@12345']);
            $basic = 9000 + $i * 3000;
            $e = Employee::firstOrCreate(['code' => 'EMP'.str_pad($i + 1, 3, '0', STR_PAD_LEFT)], [
                'user_id' => $user->id, 'company_id' => $company->id, 'department_id' => $depts[$i % 4]->id,
                'designation' => 'Executive', 'joining_date' => '2025-06-01', 'basic' => $basic, 'hra' => $basic * 0.4,
                'allowance' => 2000, 'professional_tax' => 200,
            ]);
            for ($d = now()->subMonthNoOverflow()->startOfMonth(); $d->lt(today()); $d->addDay()) {
                if ($d->isSunday() || Attendance::where('employee_id', $e->id)->whereDate('date', $d)->exists()) continue;
                Attendance::create(['employee_id' => $e->id, 'date' => $d->toDateString(), 'status' => ($d->day + $i) % 13 === 0 ? 'absent' : 'present']);
            }
            if ($i < 3) Leave::firstOrCreate(['employee_id' => $e->id, 'reason' => 'Family function'], ['from_date' => today()->addDays(3 + $i)->toDateString(), 'to_date' => today()->addDays(3 + $i)->toDateString(), 'type' => 'paid']);
        }
        app(PayrollService::class)->generate(now()->subMonthNoOverflow()->format('Y-m'));
    }
}
