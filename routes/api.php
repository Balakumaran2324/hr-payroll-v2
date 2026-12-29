<?php
use App\Http\Controllers\ApiController as A;
use App\Http\Middleware\ApiToken;
use Illuminate\Support\Facades\Route;

Route::post('/login', [A::class, 'login'])->middleware('throttle:5,1');
Route::middleware([ApiToken::class, 'throttle:60,1'])->group(function () {
    Route::post('/logout', [A::class, 'logout']);
    Route::get('/payslips', [A::class, 'payslips']);
    Route::get('/leaves', [A::class, 'leaves']);
    Route::post('/leaves', [A::class, 'applyLeave']);
    Route::middleware('role:admin,hr')->group(function () {
        Route::get('/companies', [A::class, 'companies']);
        Route::get('/departments', [A::class, 'departments']);
        Route::post('/departments', [A::class, 'addDepartment']);
        Route::put('/departments/{department}', [A::class, 'updateDepartment']);
        Route::delete('/departments/{department}', [A::class, 'deleteDepartment']);
        Route::patch('/leaves/{leave}', [A::class, 'decideLeave']);
        Route::get('/employees', [A::class, 'employees']);
        Route::get('/employees/{employee}', [A::class, 'employee'])->middleware(\Illuminate\Routing\Middleware\SubstituteBindings::class);
    });
});
