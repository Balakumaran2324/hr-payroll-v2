<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint as B;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('companies', function (B $t) { $t->id(); $t->string('name')->unique(); $t->string('email')->nullable(); $t->string('address')->nullable(); $t->string('gst', 15)->nullable(); $t->timestamps(); });
        Schema::table('employees', fn (B $t) => $t->foreignId('company_id')->nullable()->constrained()->nullOnDelete());
        Schema::table('users', function (B $t) { $t->string('api_token', 64)->nullable()->unique(); $t->timestamp('api_token_expires_at')->nullable(); });
        Schema::create('payments', function (B $t) { $t->id(); $t->string('order_id')->unique(); $t->string('payment_id')->nullable(); $t->decimal('amount', 10, 2); $t->string('note'); $t->string('status')->default('created'); $t->timestamps(); });
    }
};
