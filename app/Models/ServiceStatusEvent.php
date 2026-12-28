<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceStatusEvent extends Model
{
    protected $fillable = ['trackable_type', 'trackable_id', 'status_code', 'status_name', 'remarks', 'changed_by', 'department'];

    public function trackable()
    {
        return $this->morphTo();
    }

    public function changer()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
