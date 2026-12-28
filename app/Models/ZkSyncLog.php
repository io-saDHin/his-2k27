<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZkSyncLog extends Model
{
    protected $table = 'zk_sync_logs';

    public function device()
    {
        return $this->belongsTo(ZkDevice::class, 'device_id');
    }
}
