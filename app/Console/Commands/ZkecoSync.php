<?php

namespace App\Console\Commands;

use App\Models\ZkDevice;
use App\Support\AttendanceProcessor;
use App\Support\ZkClient;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ZkecoSync extends Command
{
    protected $signature = 'zkeco:sync {--device= : Sync a single device ID} {--no-process : Skip attendance processing}';

    protected $description = 'Poll ZKTeco devices for punch logs and process attendance (P15/P16)';

    public function handle(AttendanceProcessor $processor): int
    {
        $query = ZkDevice::where('enabled', true);
        if ($id = $this->option('device')) {
            $query->where('id', $id);
        }
        $devices = $query->get();

        if ($devices->isEmpty()) {
            $this->warn('No enabled ZKTeco devices configured.');

            return self::SUCCESS;
        }

        $total = 0;
        foreach ($devices as $device) {
            $since = $device->last_sync_at ? Carbon::parse($device->last_sync_at) : now()->subDays(2);
            $n = ZkClient::for($device)->pull($since);
            $total += $n;
            $this->line(sprintf('[%s] %s — %d new punch(es), status=%s', $device->name, $device->ip_address, $n, $device->fresh()->status));
        }

        if (! $this->option('no-process')) {
            $proc = $processor->process();
            $this->info("Attendance: {$proc['created']} created, {$proc['updated']} updated.");
        }

        $this->info("Done — {$total} new punch(es) across ".count($devices).' device(s).');

        return self::SUCCESS;
    }
}
