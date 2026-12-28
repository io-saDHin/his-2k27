<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtRoom extends Model
{
    public function surgeries()
    {
        return $this->hasMany(OtSurgery::class);
    }
}
