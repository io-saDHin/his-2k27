<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabOrderItem extends Model
{
    protected static function booted()
    {
        // P12 — dispatch to analyzers once the sample has been collected
        static::created(function (LabOrderItem $item) {
            $order = $item->labOrder;
            if (! $order || $order->status !== 'collected') {
                return;
            }
            $alreadySent = IntegrationLog::where('lab_id', $order->order_no)
                ->where('direction', 'outbound')->exists();
            if (! $alreadySent) {
                $order->dispatchToAnalyzers();
            }
        });
    }

    public function labOrder()
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function labTest()
    {
        return $this->belongsTo(LabTest::class);
    }
}
