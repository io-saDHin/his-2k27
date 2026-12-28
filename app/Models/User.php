<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role_id', 'is_active', 'must_reset_password',
    'password_changed_at', 'two_factor_enabled', 'two_factor_code', 'two_factor_expires',
    'failed_attempts', 'locked_until'])]
#[Hidden(['password', 'remember_token', 'two_factor_code'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_reset_password' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'password_changed_at' => 'datetime',
            'two_factor_expires' => 'datetime',
            'locked_until' => 'datetime',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->name === 'Super Admin';
    }

    public function canModule(string $module, string $action = 'view'): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->role?->allows($module, $action) ?? false;
    }

    public function passwordExpired(): bool
    {
        $days = (int) Setting::get('security.password_expiry_days', 0);
        if ($days <= 0 || ! $this->password_changed_at) {
            return (bool) $this->must_reset_password;
        }

        return $this->password_changed_at->addDays($days)->isPast();
    }
}
