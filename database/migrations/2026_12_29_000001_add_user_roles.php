<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('employee')->after('is_hr');
        });

        $adminEmail = env('ADMIN_EMAIL') ?: 'admin@example.com';
        DB::table('users')->where('is_hr', true)->where('email', '<>', $adminEmail)->update(['role' => 'hr']);
        DB::table('users')->where('email', $adminEmail)->update(['role' => 'admin', 'is_hr' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
