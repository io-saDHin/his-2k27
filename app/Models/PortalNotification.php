<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalNotification extends Model
{
    protected $fillable = ['portal_user_id', 'patient_id', 'type', 'title', 'body', 'link', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function portalUser()
    {
        return $this->belongsTo(PortalUser::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
