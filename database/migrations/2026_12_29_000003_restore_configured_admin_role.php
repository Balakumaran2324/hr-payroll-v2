<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $adminEmail = env('ADMIN_EMAIL') ?: 'admin@example.com';

        DB::table('users')
            ->where('email', $adminEmail)
            ->update(['role' => 'admin', 'is_hr' => true]);
    }

    public function down(): void
    {
        $adminEmail = env('ADMIN_EMAIL') ?: 'admin@example.com';

        DB::table('users')
            ->where('email', $adminEmail)
            ->update(['role' => 'hr', 'is_hr' => true]);
    }
};
