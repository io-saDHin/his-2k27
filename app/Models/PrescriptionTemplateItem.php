<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrescriptionTemplateItem extends Model
{
    public function template()
    {
        return $this->belongsTo(PrescriptionTemplate::class, 'template_id');
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }
}
