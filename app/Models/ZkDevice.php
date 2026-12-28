<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZkDevice extends Model
{
    public function punches()
    {
        return $this->hasMany(AttendanceRawLog::class, 'device_id');
    }

    public function logs()
    {
        return $this->hasMany(ZkSyncLog::class, 'device_id');
    }

    public function isOnline(): bool
    {
        return $this->enabled && $this->status === 'online';
    }

    // Minutes since last successful sync (null = never)
    public function minutesSinceSync(): ?int
    {
        return $this->last_sync_at ? (int) $this->last_sync_at->diffInMinutes(now()) : null;
    }
}
