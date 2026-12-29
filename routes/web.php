<?php
use App\Http\Controllers\{AuthController as A, EmployeeDocumentController as D, ExtraController as X, HrController as H, ReportController as R, SelfController as S};
use App\Http\Controllers\UserAdministrationController as U;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [X::class, 'google'])->name('google');
    Route::get('/auth/google/callback', [X::class, 'googleCallback']);
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [A::class, 'login'])->middleware('throttle:5,1');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [A::class, 'logout'])->name('logout');
    Route::post('/password', [A::class, 'password'])->name('password');
    Route::middleware('role:admin')->controller(U::class)->group(function () {
        Route::get('/users', 'index')->name('users');
        Route::post('/users', 'store')->name('users.store');
        Route::put('/users/{user}', 'update')->name('users.update');
    });
    Route::get('/', [S::class, 'dashboard'])->name('dashboard');
    Route::get('/leaves', [S::class, 'leaves'])->name('leaves')->middleware('role:admin,hr,employee');
    Route::post('/leaves', [S::class, 'apply'])->middleware('role:employee');
    Route::get('/payslips', [S::class, 'payslips'])->name('payslips');
    Route::get('/payslips/{payslip}', [S::class, 'payslip'])->name('payslip');
    Route::get('/my-documents', [D::class, 'index'])->name('my-documents')->middleware('role:employee');
    Route::post('/my-documents', [D::class, 'storeMine'])->name('my-documents.upload')->middleware('role:employee');
    Route::get('/documents/{document}/download', [D::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [D::class, 'destroy'])->name('documents.delete')->middleware('role:admin,hr');

    Route::middleware('role:admin,hr')->controller(X::class)->group(function () {
        Route::get('/companies', 'companies')->name('companies');
        Route::post('/companies', 'addCompany');
        Route::put('/companies/{company}', 'updateCompany')->name('companies.update');
        Route::delete('/companies/{company}', 'deleteCompany')->name('companies.delete');
        Route::post('/attendance/import', 'import')->name('attendance.import');
    });

    Route::middleware('role:admin,accounts')->controller(X::class)->group(function () {
        Route::get('/payments', 'payments')->name('payments');
        Route::post('/payments', 'order');
        Route::post('/payments/verify', 'verify')->name('payments.verify');
    });

    Route::middleware('role:admin,hr')->controller(H::class)->group(function () {
        Route::get('/departments', 'departments')->name('departments');
        Route::post('/departments', 'addDepartment');
        Route::put('/departments/{department}', 'updateDepartment')->name('departments.update');
        Route::delete('/departments/{department}', 'deleteDepartment')->name('departments.delete');
        Route::get('/employees', 'employees')->name('employees');
        Route::get('/employees/form/{employee?}', 'form')->name('employees.form');
        Route::post('/employees/save/{employee?}', 'save')->name('employees.save');
        Route::post('/employees/{employee}/documents', [D::class, 'store'])->name('employees.documents.store');
        Route::get('/attendance', 'attendance')->name('attendance');
        Route::post('/attendance', 'mark');
        Route::post('/leaves/{leave}', 'decide')->name('leaves.decide');
    });

    Route::middleware('role:admin,hr,accounts')->controller(H::class)->group(function () {
        Route::get('/payroll', 'payroll')->name('payroll');
        Route::post('/payroll', 'run');
        Route::get('/payroll/{month}/export', 'export')->where('month', '\d{4}-(0[1-9]|1[0-2])')->name('payroll.export');
    });

    Route::middleware('role:admin,hr,accounts')->controller(R::class)->group(function () {
        Route::get('/reports', 'index')->name('reports');
        Route::get('/reports/export', 'export')->name('reports.export');
    });
});
