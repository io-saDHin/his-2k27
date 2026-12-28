<?php

namespace App\Http\Controllers;

use App\Models\AnalyzerResult;
use App\Models\IntegrationLog;
use App\Models\LabMachine;
use App\Models\LabOrder;
use App\Models\LabResult;
use Illuminate\Http\Request;

class LisDashboardController extends Controller
{
    public function index(Request $request)
    {
        $machines = LabMachine::withCount('results')->latest()->get();
        $feed = AnalyzerResult::with('machine')->latest('received_at')->limit(60)->get();
        $logs = IntegrationLog::with('machine')->latest()->limit(20)->get();

        $pendingOrders = LabOrder::with(['patient', 'doctor', 'items.labTest'])
            ->whereIn('status', ['ordered', 'sent', 'collected', 'in_progress'])
            ->oldest()
            ->limit(20)
            ->get();

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $feed = $feed->filter(fn ($r) => str_contains(strtolower($r->patient_name ?? ''), strtolower($q)) ||
                str_contains(strtolower($r->lab_id ?? ''), strtolower($q)) ||
                str_contains(strtolower($r->labOrder?->order_no ?? ''), strtolower($q))
            )->values();
        }

        // P12 KPIs — incl. reports delivered and avg turnaround time today
        $todayOrderIds = LabOrder::whereDate('order_date', today())->pluck('id');
        $tatHours = AnalyzerResult::whereIn('lab_order_id', $todayOrderIds)
            ->join('lab_orders', 'analyzer_results.lab_order_id', '=', 'lab_orders.id')
            ->selectRaw('AVG((julianday(analyzer_results.received_at) - julianday(lab_orders.order_date)) * 24) as avg_tat')
            ->value('avg_tat');

        // TAT per test type (parameter) — avg hours from order to result receipt
        $tatByTest = AnalyzerResult::join('lab_orders', 'analyzer_results.lab_order_id', '=', 'lab_orders.id')
            ->selectRaw('analyzer_results.parameter as test, COUNT(*) as n, ROUND(AVG((julianday(analyzer_results.received_at) - julianday(lab_orders.order_date)) * 24), 1) as avg_hours')
            ->groupBy('analyzer_results.parameter')
            ->orderByDesc('n')
            ->limit(10)
            ->get();

        $kpis = [
            'ordered_today' => $todayOrderIds->count(),
            'pending_samples' => LabOrder::whereIn('status', ['ordered', 'sent', 'collected'])->count(),
            'processing' => LabOrder::whereIn('status', ['in_progress', 'result_received'])->count(),
            'results_received' => AnalyzerResult::whereDate('received_at', today())->count(),
            'validated' => LabResult::where('status', 'verified')->count(),
            'delivered' => LabResult::where('status', 'delivered')->count(),
            'tat' => $tatHours !== null ? round($tatHours, 1) : null,
        ];

        return view('lis.dashboard', compact('machines', 'feed', 'logs', 'pendingOrders', 'q', 'kpis', 'tatByTest'));
    }

    // Simulated analyzer sync (P10) — stands in for HL7/ASTM listener
    public function syncMachine(int $id)
    {
        $machine = LabMachine::findOrFail($id);
        $machine->update(['status' => 'online', 'last_sync_at' => now()]);

        // P12 — pick the oldest order awaiting results (Queued/Sent/Processing)
        $order = LabOrder::with(['patient', 'doctor', 'items.labTest'])
            ->whereIn('status', ['ordered', 'sent', 'collected', 'in_progress'])
            ->orderBy('id')->first();

        if (! $order) {
            IntegrationLog::create([
                'machine_id' => $machine->id, 'direction' => 'inbound', 'lab_id' => null,
                'message' => 'POLL|no pending orders — analyzer idle', 'status' => 'ok',
            ]);

            return back()->with('success', "{$machine->name} polled — no pending orders.");
        }

        $received = 0;
        foreach ($order->items as $item) {
            $test = $item->labTest;
            [$value, $unit, $range, $flag] = $this->simulateResult($test?->name);

            // Inbound raw result from machine
            AnalyzerResult::create([
                'machine_id' => $machine->id,
                'lab_order_id' => $order->id,
                'lab_id' => $order->order_no,
                'patient_name' => $order->patient?->full_name,
                'parameter' => $test?->name ?? 'Test',
                'result_value' => $value,
                'unit' => $unit,
                'reference_range' => $range,
                'flag' => $flag,
                'received_at' => now(),
            ]);

            // Auto-fill the investigation report (P10/P11) matched by Lab ID + test
            LabResult::updateOrCreate(
                ['lab_order_id' => $order->id, 'lab_test_id' => $item->lab_test_id],
                [
                    'result_value' => $value,
                    'unit' => $unit,
                    'normal_range' => $range,
                    'status' => 'completed',
                    'tested_by' => $machine->name,
                    'tested_at' => now()->toDateString(),
                    'remarks' => 'flag:'.$flag.' · auto-received from '.$machine->name,
                ]
            );
            $received++;
        }

        // Order status: Result Received (awaiting pathologist verification)
        if ($order->status !== 'completed') {
            $order->update(['status' => 'result_received']);
        }

        IntegrationLog::create([
            'machine_id' => $machine->id,
            'direction' => 'inbound',
            'lab_id' => $order->order_no,
            'message' => "OBR|{$order->order_no}|{$received} results received|ASTM/HL7 frame",
            'status' => 'ok',
        ]);

        return back()->with('success', "{$machine->name} returned {$received} result(s) for {$order->order_no}.");
    }

    // Simulated analyzer value per test name — returns [value, unit, range, flag]
    private function simulateResult(?string $name): array
    {
        $n = strtolower($name ?? '');
        $map = [
            'glucose' => [fn () => random_int(70, 160), 'mg/dL', '70-100'],
            'hemoglobin' => [fn () => round(random_int(90, 170) / 10, 1), 'g/dL', '12-16'],
            'wbc' => [fn () => round(random_int(40, 110) / 10, 1), '10^3/uL', '4-11'],
            'rbc' => [fn () => round(random_int(35, 60) / 10, 1), '10^6/uL', '4-5.5'],
            'cholesterol' => [fn () => random_int(150, 260), 'mg/dL', '<200'],
            'creatinine' => [fn () => round(random_int(50, 160) / 100, 2), 'mg/dL', '0.6-1.2'],
            'platelet' => [fn () => random_int(150, 450), '10^3/uL', '150-450'],
            'esr' => [fn () => random_int(5, 40), 'mm/hr', '0-20'],
            'bilirubin' => [fn () => round(random_int(20, 250) / 100, 1), 'mg/dL', '0.2-1.2'],
        ];
        foreach ($map as $key => [$gen, $unit, $range]) {
            if (str_contains($n, $key)) {
                $v = $gen();
                if (str_contains($range, '-')) {
                    [$lo, $hi] = array_map('floatval', explode('-', $range, 2));
                } elseif (str_starts_with($range, '<')) {
                    $lo = null;
                    $hi = (float) substr($range, 1);
                } elseif (str_starts_with($range, '>')) {
                    $lo = (float) substr($range, 1);
                    $hi = null;
                } else {
                    $lo = $hi = null;
                }
                $flag = 'normal';
                if ($hi !== null && $v > $hi) {
                    $flag = 'high';
                } elseif ($lo !== null && $v < $lo) {
                    $flag = 'low';
                }
                // ~20% of the time push an abnormal value for demo
                if ($flag === 'normal' && random_int(1, 5) === 1) {
                    if ($hi !== null) {
                        $v = $hi + random_int(5, 40);
                    } elseif ($lo !== null) {
                        $v = max(0, $lo - random_int(5, 40));
                        $flag = 'low';
                    } else {
                        $v += 50;
                    }
                    if (($hi !== null && $v > $hi) || ($lo !== null && $flag === 'low')) {
                        $flag = $flag === 'low' ? 'low' : 'high';
                    }
                }

                return [(string) $v, $unit, $range, $flag];
            }
        }
        $v = random_int(3, 98);

        return [(string) $v, 'units', '0-100', $v > 100 ? 'high' : 'normal'];
    }
}
