<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalRequest extends Model
{
    protected $fillable = [
        'portal_user_id', 'patient_id', 'type', 'subject', 'body',
        'status', 'reply', 'replied_by', 'replied_at',
    ];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime'];
    }

    public function portalUser()
    {
        return $this->belongsTo(PortalUser::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function replier()
    {
        return $this->belongsTo(User::class, 'replied_by');
    }
}
