<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\StaffNotification;
use Illuminate\Console\Command;

/** Daily: remind admins/HR about contracts expiring within N days. */
class ContractReminders extends Command
{
    protected $signature = 'his:contract-reminders {--days=30 : days ahead to warn}';

    protected $description = 'Notify admins of employee contracts expiring soon';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $expiring = Employee::where('status', 'active')
            ->whereNotNull('contract_end')
            ->whereBetween('contract_end', [today(), today()->addDays($days)])
            ->get();

        $expired = Employee::where('status', 'active')
            ->whereNotNull('contract_end')
            ->whereDate('contract_end', '<', today())->count();

        if ($expiring->isEmpty() && ! $expired) {
            $this->info('No contract expiries in window.');

            return self::SUCCESS;
        }

        $list = $expiring->map(fn ($e) => "{$e->name} ({$e->contract_end->format('d M Y')})")->implode(', ');
        StaffNotification::notifyAdmins(
            'contract_reminder',
            'Contract Expiry Reminder',
            "Expiring within {$days} days: {$list}.".($expired ? " {$expired} contract(s) already expired." : ''),
            route('his.index', 'employees'),
            null
        );

        $this->info("Notified: {$expiring->count()} expiring, {$expired} already expired.");

        return self::SUCCESS;
    }
}
