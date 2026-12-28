<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicineBatch extends Model
{
    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }
}
