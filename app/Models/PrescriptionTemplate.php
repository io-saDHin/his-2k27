<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrescriptionTemplate extends Model
{
    public function items()
    {
        return $this->hasMany(PrescriptionTemplateItem::class, 'template_id')->orderBy('sort');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
