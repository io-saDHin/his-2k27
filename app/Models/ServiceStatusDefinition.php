<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceStatusDefinition extends Model
{
    protected $table = 'service_status_definitions';

    protected $fillable = ['code', 'name', 'description', 'sort_order', 'color', 'applies_to', 'is_exception', 'active'];

    protected $casts = ['applies_to' => 'array', 'is_exception' => 'boolean', 'active' => 'boolean'];

    public function scopeActive($q)
    {
        return $q->where('active', true);
    }
}
