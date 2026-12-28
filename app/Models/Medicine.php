<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    public function batches()
    {
        return $this->hasMany(MedicineBatch::class);
    }

    public function stockQty(): int
    {
        return (int) $this->batches()->sum('qty');
    }
}
