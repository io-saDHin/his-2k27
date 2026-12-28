<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginAttempt extends Model
{
    public $timestamps = false;

    protected $fillable = ['email', 'ip', 'success', 'user_agent'];

    protected $casts = ['success' => 'boolean', 'created_at' => 'datetime'];
}
