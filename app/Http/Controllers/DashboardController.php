<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\PharmacySale;
use App\Models\Visit;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = today();

        $invoicedToday = Invoice::whereDate('date', $today)->sum('total');
        $invoicedTotal = Invoice::sum('total');
        $discountToday = Invoice::whereDate('date', $today)->sum('discount')
            + PharmacySale::whereDate('date', $today)->sum('discount');
        $dueTotal = Invoice::sum(DB::raw('total - amount_received'));
        $dueToday = Invoice::whereDate('date', $today)->sum(DB::raw('total - amount_received'));
        $cashInToday = InvoicePayment::whereDate('date', $today)->where('method', 'cash')->sum('amount')
            + PharmacySale::whereDate('date', $today)->where('payment_method', 'cash')->sum('total');

        $newPatientsToday = Patient::whereDate('created_at', $today)->count();
        $totalPatients = Patient::count();
        $ipdToday = Admission::where('status', 'admitted')->count();
        $appointmentsToday = Appointment::whereDate('appointment_date', $today)->count();
        $visitsToday = Visit::whereDate('visit_date', $today)->count();

        $refundToday = PharmacySale::whereDate('date', $today)->where('status', 'returned')->sum('total');
        $cashOutToday = Voucher::where('type', 'payment')->whereDate('date', $today)->count();
        $pendingLab = LabOrder::whereNotIn('status', ['completed', 'cancelled'])->count();

        $groups = collect(config('his.modules'))->groupBy(fn ($m) => $m['group'] ?? 'Other', true);
        $counts = [];
        foreach (config('his.modules') as $key => $m) {
            $counts[$key] = (new ($m['model']))->newQuery()->count();
        }

        $activity = AuditLog::with('user')->latest()->limit(12)->get();

        return view('dashboard', compact(
            'invoicedToday', 'invoicedTotal', 'discountToday', 'dueTotal', 'dueToday',
            'cashInToday', 'newPatientsToday', 'totalPatients', 'ipdToday',
            'appointmentsToday', 'visitsToday', 'refundToday', 'cashOutToday',
            'pendingLab', 'groups', 'counts', 'activity'
        ));
    }
}
