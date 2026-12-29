<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint as B;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (B $t) { $t->id(); $t->string('name'); $t->string('email')->unique(); $t->string('password'); $t->boolean('is_hr')->default(false); $t->rememberToken(); $t->timestamps(); });
        Schema::create('departments', function (B $t) { $t->id(); $t->string('name')->unique(); $t->timestamps(); });
        Schema::create('employees', function (B $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('department_id')->constrained();
            $t->string('code')->unique(); $t->string('designation'); $t->date('joining_date');
            foreach (['basic', 'hra', 'allowance', 'tds', 'professional_tax'] as $c) $t->decimal($c, 10, 2)->default(0);
            $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('attendances', function (B $t) { $t->id(); $t->foreignId('employee_id')->constrained()->cascadeOnDelete(); $t->date('date'); $t->string('status'); $t->timestamps(); $t->unique(['employee_id', 'date']); });
        Schema::create('leaves', function (B $t) { $t->id(); $t->foreignId('employee_id')->constrained()->cascadeOnDelete(); $t->date('from_date'); $t->date('to_date'); $t->string('type'); $t->string('reason'); $t->string('status')->default('pending'); $t->timestamps(); });
        Schema::create('payslips', function (B $t) {
            $t->id(); $t->foreignId('employee_id')->constrained()->cascadeOnDelete(); $t->string('month', 7);
            foreach (['lop_days', 'gross', 'lop', 'pf', 'esi', 'professional_tax', 'tds', 'net'] as $c) $t->decimal($c, 10, 2);
            $t->timestamps(); $t->unique(['employee_id', 'month']);
        });
    }
};
