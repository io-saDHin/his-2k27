<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PacsStudy extends Model
{
    protected $guarded = [];

    protected $casts = ['study_date' => 'date'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function images()
    {
        return $this->hasMany(PacsImage::class)->orderBy('instance_no');
    }
}
