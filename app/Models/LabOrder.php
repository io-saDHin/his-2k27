<?php

namespace App\Models;

use App\Services\MedicalServiceTrackingService;
use Illuminate\Database\Eloquent\Model;

class LabOrder extends Model
{
    protected $casts = [
        'order_date' => 'date',
        'collected_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Record a tracking event whenever the workflow status changes
        static::updated(function (LabOrder $o) {
            if ($o->wasChanged('status')) {
                MedicalServiceTrackingService::recordEvent(
                    $o,
                    MedicalServiceTrackingService::labStatusCode($o->status),
                    'Status: '.$o->getOriginal('status').' → '.$o->status,
                    null,
                    'LIS'
                );
            }
        });
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function items()
    {
        return $this->hasMany(LabOrderItem::class);
    }

    public function results()
    {
        return $this->hasMany(LabResult::class);
    }

    // P10 — outbound: push order to all enabled analyzer machines (HL7/ASTM/TCP/Serial simulated)
    public function dispatchToAnalyzers(): void
    {
        $machines = LabMachine::where('enabled', true)->get();
        if ($machines->isEmpty()) {
            return;
        }

        $this->loadMissing(['patient', 'doctor', 'items.labTest']);
        $tests = $this->items->map(fn ($i) => $i->labTest?->name)->filter()->implode(', ');
        $protocols = ['hl7' => 'HL7 v2.5 ORM^O01', 'astm' => 'ASTM E1394 ENQ/ACK', 'tcp' => 'TCP frame', 'serial' => 'Serial 9600 8N1'];

        foreach ($machines as $mc) {
            $proto = $protocols[$mc->protocol] ?? 'HL7 v2.5';
            IntegrationLog::create([
                'machine_id' => $mc->id,
                'direction' => 'outbound',
                'lab_id' => $this->order_no,
                'message' => sprintf(
                    '%s|%s|ORDER|%s|%s|%s|%s|DOB:%s|SEX:%s',
                    $proto, $mc->name, $this->order_no,
                    $this->patient?->full_name, $this->doctor?->name ?? '—',
                    $tests ?: 'panel', $this->patient?->dob ?? '—',
                    strtoupper(substr($this->patient?->gender ?? 'u', 0, 1))
                ),
                'status' => 'ok',
            ]);
        }

        if (! in_array($this->status, ['completed', 'cancelled', 'result_received'], true)) {
            $this->update(['status' => 'sent']);
        }
    }
}
