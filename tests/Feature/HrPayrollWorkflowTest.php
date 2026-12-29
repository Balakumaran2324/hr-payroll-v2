<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\PayrollService;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HrPayrollWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_access_is_restricted_and_accounts_can_open_payroll_reports(): void
    {
        $employee = $this->user('employee');
        $accounts = $this->user('accounts');
        $hr = $this->user('hr');

        $this->actingAs($employee)->get('/employees')->assertForbidden();
        $this->actingAs($accounts)->get('/payroll')->assertOk();
        $this->actingAs($accounts)->get('/reports?type=leaves')->assertForbidden();
        $this->actingAs($hr)->get('/reports?type=leaves')->assertOk();
    }

    public function test_admin_can_create_staff_access_and_hr_can_update_department_and_company(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/users', [
            'name' => 'New Accounts User',
            'email' => 'new-accounts@example.test',
            'role' => 'accounts',
            'password' => 'Password@123',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'new-accounts@example.test', 'role' => 'accounts']);
        $this->actingAs($admin)->get('/users')->assertOk();

        $hr = $this->user('hr');
        $department = Department::create(['name' => 'Operations']);
        $company = Company::create(['name' => 'Example Company']);
        $this->actingAs($hr)->put(route('departments.update', $department), ['name' => 'Operations 2'])
            ->assertRedirect();
        $this->actingAs($hr)->put(route('companies.update', $company), [
            'name' => 'Example Company 2',
            'email' => '',
            'address' => '',
            'gst' => '',
        ])->assertRedirect();

        $this->assertDatabaseHas('departments', ['id' => $department->id, 'name' => 'Operations 2']);
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'Example Company 2']);
        $this->actingAs($hr)->get('/departments')->assertOk();
        $this->actingAs($hr)->get('/companies')->assertOk();
    }

    public function test_hr_can_create_and_edit_an_employee_login_and_profile(): void
    {
        $hr = $this->user('hr');
        $department = Department::create(['name' => 'People']);
        $data = [
            'name' => 'New Employee',
            'email' => 'new-employee@example.test',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'code' => 'EMP-CREATE-01',
            'department_id' => $department->id,
            'company_id' => '',
            'designation' => 'Coordinator',
            'joining_date' => today()->toDateString(),
            'basic' => 10000,
            'hra' => 2000,
            'allowance' => 500,
            'tds' => 0,
            'professional_tax' => 0,
            'active' => 1,
        ];

        $this->actingAs($hr)->post('/employees/save', $data)->assertRedirect(route('employees'));
        $employee = Employee::where('code', 'EMP-CREATE-01')->firstOrFail();
        $this->assertSame('employee', $employee->user->role);
        $this->actingAs($hr)->get(route('employees.form', $employee))->assertOk();
        unset($data['password'], $data['password_confirmation']);
        $data['designation'] = 'Senior Coordinator';
        $this->actingAs($hr)->post(route('employees.save', $employee), $data)->assertRedirect(route('employees'));
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'designation' => 'Senior Coordinator']);
    }

    public function test_employee_can_apply_leave_but_cannot_submit_an_overlapping_request(): void
    {
        [$user, $employee] = $this->employee();
        $from = today()->addDays(3)->toDateString();
        $to = today()->addDays(4)->toDateString();

        $this->actingAs($user)->post('/leaves', [
            'from_date' => $from,
            'to_date' => $to,
            'type' => 'paid',
            'reason' => 'Family event',
        ])->assertRedirect();

        $this->actingAs($user)->post('/leaves', [
            'from_date' => $to,
            'to_date' => today()->addDays(5)->toDateString(),
            'type' => 'unpaid',
            'reason' => 'Another event',
        ])->assertSessionHasErrors('from_date');

        $this->assertDatabaseCount('leaves', 1);
    }

    public function test_accounts_api_token_cannot_submit_an_employee_leave(): void
    {
        [$user, $employee] = $this->employee();
        $token = 'account-api-token';
        $user->forceFill([
            'role' => 'accounts',
            'is_hr' => false,
            'api_token' => hash('sha256', $token),
            'api_token_expires_at' => now()->addHour(),
        ])->save();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/leaves', [
                'from_date' => today()->addDays(3)->toDateString(),
                'to_date' => today()->addDays(3)->toDateString(),
                'type' => 'paid',
                'reason' => 'Family event',
            ])
            ->assertForbidden();
    }

    public function test_payroll_counts_an_absence_once_and_can_be_regenerated(): void
    {
        [, $employee] = $this->employee([
            'basic' => 3100,
            'hra' => 0,
            'allowance' => 0,
            'joining_date' => now()->startOfMonth()->toDateString(),
        ]);
        Attendance::create([
            'employee_id' => $employee->id,
            'date' => now()->startOfMonth()->toDateString(),
            'status' => 'absent',
        ]);

        $month = now()->format('Y-m');
        $service = app(PayrollService::class);
        $this->assertSame(1, $service->generate($month));
        $this->assertSame(1, $service->generate($month));

        $this->assertDatabaseCount('payslips', 1);
        $this->assertDatabaseHas('payslips', [
            'employee_id' => $employee->id,
            'month' => $month,
            'lop_days' => 1,
            'lop' => 100,
        ]);
    }

    public function test_attendance_updates_are_upserted_and_unknown_employee_ids_are_rejected(): void
    {
        [, $employee] = $this->employee();
        $service = app(AttendanceService::class);
        $date = today()->subDay()->toDateString();

        $this->assertSame(1, $service->mark($date, [$employee->id => 'present']));
        $this->assertSame(1, $service->mark($date, [$employee->id => 'half']));
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', ['employee_id' => $employee->id, 'status' => 'half']);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->mark($date, [999999 => 'present']);
    }

    public function test_attendance_import_deduplicates_employee_dates_and_reports_skipped_rows(): void
    {
        [, $employee] = $this->employee();
        $date = today()->subDay()->toDateString();
        $result = app(AttendanceService::class)->import([
            ['code', 'date', 'status'],
            [$employee->code, $date, 'present'],
            [$employee->code, $date, 'half'],
            ['UNKNOWN', $date, 'present'],
        ]);

        $this->assertSame(1, $result['saved']);
        $this->assertSame([4], $result['skipped']);
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', ['employee_id' => $employee->id, 'status' => 'half']);
    }

    public function test_employee_documents_are_stored_privately_and_download_authorization_is_enforced(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);
        [$employeeUser, $employee] = $this->employee();

        $this->actingAs($employeeUser)->post('/my-documents', [
            'document' => UploadedFile::fake()->create('identity.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $this->actingAs($employeeUser)->get('/my-documents')->assertOk();

        $document = EmployeeDocument::firstOrFail();
        Storage::disk('local')->assertExists($document->path);
        $this->get('/storage/'.$document->path)->assertNotFound();
        $this->actingAs($employeeUser)->get(route('documents.download', $document))->assertOk();

        $otherEmployee = $this->user('employee');
        $this->actingAs($otherEmployee)->get(route('documents.download', $document))->assertForbidden();
    }

    public function test_razorpay_order_and_capture_are_verified_before_marking_paid(): void
    {
        config([
            'services.razorpay.key' => 'test_key',
            'services.razorpay.secret' => 'test_secret',
        ]);
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_123'], 200),
            'https://api.razorpay.com/v1/payments/pay_123' => Http::response([
                'id' => 'pay_123',
                'order_id' => 'order_123',
                'status' => 'authorized',
                'amount' => 25000,
                'currency' => 'INR',
            ], 200),
            'https://api.razorpay.com/v1/payments/pay_123/capture' => Http::response([
                'id' => 'pay_123',
                'order_id' => 'order_123',
                'status' => 'captured',
            ], 200),
        ]);

        $service = app(PaymentService::class);
        $payment = $service->createOrder(['amount' => '250.00', 'note' => 'Demo expense']);
        $signature = hash_hmac('sha256', 'order_123|pay_123', 'test_secret');

        $verified = $service->verify([
            'razorpay_order_id' => 'order_123',
            'razorpay_payment_id' => 'pay_123',
            'razorpay_signature' => $signature,
        ]);

        $this->assertSame($payment->id, $verified->id);
        $this->assertSame('paid', $verified->status);
        $this->assertSame('pay_123', $verified->payment_id);
        $this->assertSame($verified->id, $service->verify([
            'razorpay_order_id' => 'order_123',
            'razorpay_payment_id' => 'pay_123',
            'razorpay_signature' => $signature,
        ])->id);
        Http::assertSentCount(3);
    }

    private function user(string $role): User
    {
        $user = new User();
        $user->forceFill([
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.uniqid().'@example.test',
            'password' => 'Password@123',
            'role' => $role,
            'is_hr' => in_array($role, ['admin', 'hr'], true),
        ])->save();

        return $user;
    }

    private function employee(array $attributes = []): array
    {
        $user = $this->user('employee');
        $department = Department::create(['name' => 'Dept '.uniqid()]);
        $employee = Employee::create(array_merge([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'code' => 'EMP'.uniqid(),
            'designation' => 'Analyst',
            'joining_date' => Carbon::now()->subMonth()->toDateString(),
            'basic' => 3100,
            'hra' => 0,
            'allowance' => 0,
            'tds' => 0,
            'professional_tax' => 0,
            'active' => true,
        ], $attributes));

        return [$user, $employee];
    }
}
