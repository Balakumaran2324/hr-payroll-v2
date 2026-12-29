<?php
namespace App\Models;

class User extends \Illuminate\Foundation\Auth\User
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_HR = 'hr';
    public const ROLE_ACCOUNTS = 'accounts';
    public const ROLE_EMPLOYEE = 'employee';

    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token', 'api_token'];
    protected $casts = [
        'password' => 'hashed',
        'is_hr' => 'boolean',
        'api_token_expires_at' => 'datetime',
    ];

    public function employee() { return $this->hasOne(Employee::class); }

    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool { return $this->hasRole(self::ROLE_ADMIN); }
    public function isHr(): bool { return $this->hasRole([self::ROLE_ADMIN, self::ROLE_HR]); }
    public function isAccounts(): bool { return $this->hasRole([self::ROLE_ADMIN, self::ROLE_ACCOUNTS]); }
}
