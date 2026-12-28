<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PharmacySale;
use Illuminate\Http\Request;

class PharmacyDashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = today();

        $totalStock = MedicineBatch::sum('qty');
        $lowStock = Medicine::where('status', 'active')
            ->get()
            ->filter(fn ($m) => $m->stockQty() <= $m->reorder_level)
            ->count();
        $expired = MedicineBatch::where('expiry_date', '<', $today)->where('qty', '>', 0)->count();
        $expiring30 = MedicineBatch::whereBetween('expiry_date', [$today, today()->addDays(30)])->where('qty', '>', 0)->count();

        $available = max(0, $totalStock - $lowStock - $expired);

        $salesToday = PharmacySale::whereDate('date', $today)->where('status', '!=', 'cancelled');
        $todayStats = [
            'patients' => Patient::whereDate('created_at', $today)->count(),
            'invoices' => (clone $salesToday)->count(),
            'paid' => (clone $salesToday)->whereIn('payment_method', ['cash', 'card', 'bkash', 'nagad', 'bank'])->sum('total'),
            'discount' => (clone $salesToday)->sum('discount'),
            'due' => 0,
            'refund' => PharmacySale::whereDate('date', $today)->where('status', 'returned')->sum('total'),
        ];

        $ipdPending = Admission::where('status', 'admitted')->count();

        $from = $request->query('from', today()->toDateString());
        $to = $request->query('to', today()->toDateString());
        $recentSales = PharmacySale::whereBetween('date', [$from, $to])->latest()->limit(15)->get();

        return view('pharmacy.dashboard', compact(
            'totalStock', 'lowStock', 'expired', 'expiring30', 'available',
            'todayStats', 'ipdPending', 'recentSales', 'from', 'to'
        ));
    }
}
