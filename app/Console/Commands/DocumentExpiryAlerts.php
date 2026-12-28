<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\StaffNotification;
use Illuminate\Console\Command;

class DocumentExpiryAlerts extends Command
{
    protected $signature = 'his:document-expiry {--days=30 : Warn this many days before expiry}';

    protected $description = 'Alert staff about licenses/documents expiring soon or already expired';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $soon = Document::whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays($days)->toDateString())
            ->where('status', '!=', 'archived')
            ->get();

        if ($soon->isEmpty()) {
            $this->info('No documents expiring within '.$days.' days.');

            return self::SUCCESS;
        }

        $expired = $soon->where('expiry_date', '<', now()->toDateString())->count();
        $lines = $soon->map(fn ($d) => sprintf(
            '%s (%s) — expires %s%s',
            $d->title, $d->type, $d->expiry_date->format('d M Y'),
            $d->expiry_date->isPast() ? ' [EXPIRED]' : ''
        ))->implode("\n");

        StaffNotification::notifyAdmins(
            'document_expiry',
            'Document/License Expiry Alert',
            "{$soon->count()} document(s) expiring within {$days} days ({$expired} already expired):\n{$lines}"
        );

        $this->info("Alerted admins about {$soon->count()} document(s).");

        return self::SUCCESS;
    }
}
