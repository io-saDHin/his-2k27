<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    protected $fillable = ['filename', 'size_bytes', 'type', 'status', 'notes', 'created_by'];

    protected $casts = ['size_bytes' => 'integer'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
