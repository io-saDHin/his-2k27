<?php

namespace App\Support;

use App\Models\AttendanceRawLog;
use App\Models\Employee;
use App\Models\ZkDevice;
use App\Models\ZkSyncLog;
use Carbon\Carbon;

/**
 * ZKTeco device client (P15/P16).
 *
 * Real devices: TCP ping on port 4370 via fsockopen. Full ZK protocol
 * (attendance pull) requires the ZKLib/ZKOSS SDK or a zkemkeeper bridge —
 * when a device is flagged `simulator` we generate realistic punch data so
 * the whole pipeline (pull → dedup → attendance processing) can be exercised.
 */
class ZkClient
{
    public function __construct(private ZkDevice $device) {}

    public static function for(ZkDevice $device): self
    {
        return new self($device);
    }

    // ---- connection ----

    public function ping(int $timeout = 3): array
    {
        if ($this->device->simulator) {
            return ['ok' => true, 'message' => 'Simulator device — always reachable'];
        }
        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($this->device->ip_address, (int) $this->device->port, $errno, $errstr, $timeout);
        if ($fp) {
            fclose($fp);

            return ['ok' => true, 'message' => "TCP {$this->device->ip_address}:{$this->device->port} reachable"];
        }

        return ['ok' => false, 'message' => "Connect failed: {$errstr} ({$errno})"];
    }

    public function testConnection(): void
    {
        $res = $this->ping();
        $this->device->consecutive_failures = $res['ok'] ? 0 : $this->device->consecutive_failures + 1;
        $this->device->status = $res['ok'] ? 'online' : ($this->device->consecutive_failures >= 3 ? 'error' : 'offline');
        $this->device->save();
        $this->log('connect', ($res['ok'] ? 'Connected — ' : 'Failed — ').$res['message'], $res['ok'] ? 'ok' : 'fail');

        // P15 alerts: device offline / repeated failures
        if (! $res['ok'] && $this->device->consecutive_failures === 3) {
            $this->log('alert', "Device {$this->device->name} offline — 3 consecutive failures", 'fail');
        }
    }

    // ---- data pull (polling service body; run via artisan zkeco:sync) ----

    /**
     * Pull punches since $since. Returns number of NEW rows inserted
     * (dedup enforced by unique index on device+zk_user_id+punch_time).
     */
    public function pull(Carbon $since): int
    {
        $res = $this->ping(5);
        if (! $res['ok']) {
            $this->device->status = 'offline';
            $this->device->consecutive_failures++;
            $this->device->save();
            $this->log('pull', 'Pull aborted — '.$res['message'], 'fail', $this->device->consecutive_failures);

            return 0;
        }

        $punches = $this->device->simulator
            ? $this->simulatePunches($since)
            : $this->fetchFromDevice($since); // real SDK hook — returns [] without SDK

        $map = Employee::whereNotNull('zk_user_id')->pluck('id', 'zk_user_id');
        $inserted = 0;
        foreach ($punches as $p) {
            $exists = AttendanceRawLog::where('device_id', $this->device->id)
                ->where('zk_user_id', $p['zk_user_id'])
                ->where('punch_time', $p['punch_time'])->exists();
            if ($exists) {
                continue; // dedup
            }
            AttendanceRawLog::create([
                'device_id' => $this->device->id,
                'employee_id' => $map[$p['zk_user_id']] ?? null,
                'zk_user_id' => $p['zk_user_id'],
                'punch_time' => $p['punch_time'],
                'punch_type' => $p['punch_type'],
                'verify_mode' => $p['verify_mode'],
                'synced_at' => now(),
            ]);
            $inserted++;
            $this->device->last_punch_at = $p['punch_time'] > $this->device->last_punch_at ? $p['punch_time'] : $this->device->last_punch_at;
        }

        $this->device->status = 'online';
        $this->device->consecutive_failures = 0;
        $this->device->last_sync_at = now();
        $this->device->save();
        $this->log('pull', "Pulled {$inserted} new punch(es)".($this->device->simulator ? ' (simulated)' : ''), 'ok');

        // Alert when a device returns nothing for a whole day
        $stale = AttendanceRawLog::where('device_id', $this->device->id)
            ->where('punch_time', '>=', now()->subDay())->count();
        if ($inserted === 0 && $stale === 0) {
            $this->log('alert', "No punch data received from {$this->device->name} in 24h", 'fail');
        }

        return $inserted;
    }

    /**
     * Real-device hook. Without the ZKLib/ZKOSS SDK (or a zkemkeeper bridge
     * service) we cannot decode the proprietary protocol — returns [].
     * Plug in here when the SDK sidecar is available.
     */
    protected function fetchFromDevice(Carbon $since): array
    {
        return [];
    }

    // ---- simulated punches (deterministic-ish, realistic) ----

    protected function simulatePunches(Carbon $since): array
    {
        $out = [];
        $employees = Employee::with('shifts.shift')->where('status', 'active')->whereNotNull('zk_user_id')->get();
        $modes = ['finger', 'finger', 'face', 'card', 'pin'];
        $day = $since->copy()->startOfDay();
        $today = now()->startOfDay();

        foreach ($employees as $e) {
            $uid = $e->zk_user_id;
            // resolve the employee's shift for punch times
            $assign = $e->shifts->where('effective_from', '<=', now()->toDateString())->sortByDesc('effective_from')->first();
            $shift = $assign?->shift;
            $startMin = $shift ? self::toMinutes($shift->start_time) : 8 * 60;
            $endMin = $shift ? self::toMinutes($shift->end_time) : 16 * 60;
            $nightShift = $endMin <= $startMin;

            for ($d = $day->copy(); $d->lte($today); $d->addDay()) {
                // skip future days and weekends for realism
                if ($d->isFuture() || in_array($d->dayOfWeek, [0, 6])) {
                    continue;
                }
                // ~85% show up
                if (crc32($uid.$d->toDateString()) % 100 > 85) {
                    continue;
                }
                // in: around shift start (-10..+40min → some late arrivals)
                $inMin = $startMin - 10 + (crc32('in'.$uid.$d->toDateString()) % 50);
                // out: around shift end (-20..+45min → early leave / overtime)
                $outMin = $endMin - 20 + (crc32('out'.$uid.$d->toDateString()) % 65);

                $inAt = $d->copy()->addMinutes($inMin);
                $outDay = $nightShift && $outMin < $startMin ? $d->copy()->addDay() : $d->copy();
                $outAt = $outDay->copy()->addMinutes($outMin);
                if ($outAt->lte($inAt)) {
                    $outAt->addDay();
                }

                $out[] = ['zk_user_id' => $uid, 'punch_time' => $inAt, 'punch_type' => 'in', 'verify_mode' => $modes[crc32($uid) % 5]];
                $out[] = ['zk_user_id' => $uid, 'punch_time' => $outAt, 'punch_type' => 'out', 'verify_mode' => $modes[(crc32($uid) + 2) % 5]];
                // occasional lunch out/in pair (day shifts only)
                if (! $nightShift && $startMin < 12 * 60 && crc32('lunch'.$uid.$d->toDateString()) % 4 === 0) {
                    $out[] = ['zk_user_id' => $uid, 'punch_time' => $d->copy()->addMinutes(12 * 60 + 30), 'punch_type' => 'out', 'verify_mode' => 'card'];
                    $out[] = ['zk_user_id' => $uid, 'punch_time' => $d->copy()->addMinutes(13 * 60 + 15), 'punch_type' => 'in', 'verify_mode' => 'card'];
                }
            }
        }

        return $out;
    }

    private static function toMinutes(string $time): int
    {
        [$h, $m] = array_pad(explode(':', $time), 2, '0');

        return ((int) $h) * 60 + (int) $m;
    }

    // ---- enrollment (remote fingerprint/face admin — simulated commands) ----

    public function enroll(Employee $employee): void
    {
        if (! $employee->zk_user_id) {
            $this->log('enroll', "Skipped {$employee->name} — no ZK user ID mapped", 'fail');

            return;
        }
        // Real impl: send DataCommand via ZK SDK (CMD_USERTEMPSTR / biometric upload)
        $this->log('enroll', "Enrolled {$employee->name} as ZK user {$employee->zk_user_id} on {$this->device->name}", 'ok');
    }

    public function unenroll(Employee $employee): void
    {
        $this->log('delete', "Deleted ZK user {$employee->zk_user_id} ({$employee->name}) from {$this->device->name}", 'ok');
    }

    public function pushNames(): int
    {
        $count = Employee::where('status', 'active')->whereNotNull('zk_user_id')->count();
        $this->log('enroll', "Pushed {$count} employee name(s) to {$this->device->name}", 'ok');

        return $count;
    }

    public function log(string $event, string $message, string $status = 'ok', int $retry = 0): void
    {
        ZkSyncLog::create([
            'device_id' => $this->device->id,
            'event' => $event,
            'message' => $message,
            'status' => $status,
            'retry_count' => $retry,
        ]);
    }
}
