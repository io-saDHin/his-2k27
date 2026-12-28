<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $casts = ['permissions' => 'array', 'is_system' => 'boolean'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function allows(string $module, string $action): bool
    {
        $perms = $this->permissions ?? [];

        return in_array($action, $perms[$module] ?? [], true);
    }
}
