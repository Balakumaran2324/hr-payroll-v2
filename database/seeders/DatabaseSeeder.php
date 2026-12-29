<?php
namespace Database\Seeders;
use App\Models\User;

class DatabaseSeeder extends \Illuminate\Database\Seeder
{
    public function run(): void
    {
        $password = env('ADMIN_PASSWORD');
        if (strlen((string) $password) < 8) { $this->command->error('Set ADMIN_PASSWORD (8+ characters) in .env'); return; }
        $u = User::firstOrNew(['email' => env('ADMIN_EMAIL') ?: 'admin@example.com']);
        $u->fill(['name' => 'System Admin', 'password' => $password])
            ->forceFill(['is_hr' => true, 'role' => User::ROLE_ADMIN])
            ->save();
    }
}
