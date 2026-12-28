<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\DiscountType;
use App\Models\Doctor;
use App\Models\Guarantor;
use App\Models\HealthCard;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Patient;
use App\Models\Refund;
use App\Models\VoucherEntry;
use App\Services\SmsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public const SERVICE_TYPES = [
        'opd' => 'OPD Visit', 'ipd' => 'IPD Admission', 'lab' => 'Investigation / LIS',
        'pharmacy' => 'Pharmacy', 'consultation' => 'Doctor Fee', 'surgery' => 'Surgery / OT',
        'ambulance' => 'Ambulance', 'canteen' => 'Canteen', 'general' => 'General',
    ];

    // ---------- dashboard ----------

    public function dashboard()
    {
        $today = today();
        $outstanding = Invoice::where('status', '!=', 'cancelled')->whereColumn('amount_received', '<', 'total')->sum(DB::raw('total - amount_received'));
        $todayCollection = InvoicePayment::whereDate('date', $today)->sum('amount');
        $openRegister = CashRegister::where('status', 'open')->with('cashier:id,name')->first();
        $pendingRefunds = Refund::where('status', 'pending')->count();
        $pendingDiscounts = Invoice::where('discount_status', 'pending')->count();
        $recent = Invoice::with('patient:id,full_name,patient_no')->latest()->limit(8)->get();

        return view('billing.dashboard', compact('outstanding', 'todayCollection', 'openRegister', 'pendingRefunds', 'pendingDiscounts', 'recent'));
    }

    // ---------- invoice create/store ----------

    public function create(Request $request)
    {
        // allow deep-links (e.g. emergency registration) to prefill patient/service
        $prefill = $request->only(['patient_id', 'service_type', 'doctor_id']);
        if ($prefill) {
            $request->session()->flashInput($prefill);
        }

        return view('billing.create', [
            'patients' => Patient::orderBy('full_name')->get(['id', 'full_name', 'patient_no', 'phone']),
            'doctors' => Doctor::where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'guarantors' => Guarantor::where('active', true)->orderBy('name')->get(),
            'discountTypes' => DiscountType::where('active', true)->get(),
            'healthCards' => HealthCard::with('patient:id,patient_no,phone')->where('status', 'active')->orderBy('card_no')->get(),
            'serviceTypes' => self::SERVICE_TYPES,
            'openRegister' => CashRegister::where('status', 'open')->first(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'service_type' => 'required|in:'.implode(',', array_keys(self::SERVICE_TYPES)),
            'doctor_id' => 'nullable|exists:doctors,id',
            'guarantor_id' => 'nullable|exists:guarantors,id',
            'date' => 'required|date',
            'due_date' => 'nullable|date',
            'counter' => 'nullable|string|max:50',
            'discount_type_id' => 'nullable|exists:discount_types,id',
            'health_card_id' => 'nullable|exists:health_cards,id',
            'notes' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.tax' => 'nullable|numeric|min:0',
        ]);

        $items = collect($data['items'])->filter(fn ($i) => trim($i['description'] ?? '') !== '');
        abort_if($items->isEmpty(), 422, 'Add at least one item.');

        $subtotal = $items->sum(fn ($i) => $i['quantity'] * $i['unit_price']);
        $itemDiscount = $items->sum(fn ($i) => ($i['discount'] ?? 0));
        $tax = $items->sum(fn ($i) => ($i['tax'] ?? 0));

        // invoice-level discount from discount type
        $discountAmt = 0;
        $discountStatus = 'none';
        if (! empty($data['discount_type_id'])) {
            $dt = DiscountType::find($data['discount_type_id']);
            if ($dt) {
                $discountAmt = $dt->kind === 'percent'
                    ? round(($subtotal - $itemDiscount) * $dt->value / 100, 2)
                    : min($dt->value, $subtotal - $itemDiscount);
                $discountStatus = $dt->requires_approval ? 'pending' : 'approved';
            }
        }

        // health-card member discount (auto-applied, no approval needed)
        $healthCard = null;
        $healthCardDiscount = 0;
        // auto-suggest: no card chosen → match by linked patient, then by phone
        if (empty($data['health_card_id'])) {
            $patient = Patient::find($data['patient_id']);
            $card = HealthCard::where('status', 'active')->where('patient_id', $patient->id)
                ->get()->first(fn ($c) => $c->isUsable());
            if (! $card && $patient?->phone) {
                $digits = preg_replace('/\D/', '', $patient->phone);
                $card = HealthCard::where('status', 'active')->get()
                    ->first(fn ($c) => $c->isUsable() && $c->phone && preg_replace('/\D/', '', $c->phone) === $digits);
            }
            $data['health_card_id'] = $card?->id;
        }
        if (! empty($data['health_card_id'])) {
            $healthCard = HealthCard::find($data['health_card_id']);
            if ($healthCard?->isUsable()) {
                $base = $subtotal - $itemDiscount - $discountAmt;
                $healthCardDiscount = $healthCard->consult_discount
                    ? min((float) $healthCard->consult_discount, $base)
                    : round($base * ((float) $healthCard->discount_percent) / 100, 2);
                $discountAmt = round($discountAmt + $healthCardDiscount, 2);
                if ($discountStatus === 'none') {
                    $discountStatus = 'approved';
                }
            } else {
                $healthCard = null;
            }
        }

        $total = round($subtotal - $itemDiscount - $discountAmt + $tax, 2);
        abort_if($total < 0, 422, 'Discount exceeds invoice total.');

        $invoice = DB::transaction(function () use ($data, $items, $subtotal, $itemDiscount, $discountAmt, $tax, $total, $discountStatus, $healthCard, $healthCardDiscount) {
            $next = Invoice::where('invoice_no', 'like', 'INV-%')->count() + 1;
            $invoice = new Invoice;
            $invoice->forceFill([
                'invoice_no' => sprintf('INV-%04d', $next),
                'patient_id' => $data['patient_id'],
                'service_type' => $data['service_type'],
                'doctor_id' => $data['doctor_id'] ?? null,
                'guarantor_id' => $data['guarantor_id'] ?? null,
                'health_card_id' => $healthCard?->id,
                'admission_id' => null,
                'date' => $data['date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => $itemDiscount + $discountAmt,
                'total' => $total,
                'amount_received' => 0,
                'status' => 'unpaid',
                'discount_type_id' => $data['discount_type_id'] ?? null,
                'discount_status' => $discountStatus,
                'approved_by' => $discountStatus === 'approved' && ! empty($data['discount_type_id']) ? Auth::id() : null,
                'notes' => trim(($data['notes'] ?? '').($healthCard ? " [Health Card {$healthCard->card_no} discount ".number_format($healthCardDiscount, 2).' applied]' : '')),
                'counter' => $data['counter'] ?? null,
                'created_by' => Auth::id(),
            ])->save();

            foreach ($items as $i) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'description' => $i['description'],
                    'quantity' => $i['quantity'],
                    'unit_price' => $i['unit_price'],
                    'discount' => $i['discount'] ?? 0,
                    'tax' => $i['tax'] ?? 0,
                    'amount' => round($i['quantity'] * $i['unit_price'] - ($i['discount'] ?? 0) + ($i['tax'] ?? 0), 2),
                ]);
            }

            return $invoice;
        });

        return redirect()->route('billing.show', $invoice)->with('success', "Invoice {$invoice->invoice_no} created.");
    }

    // ---------- invoice view / print / pay ----------

    public function show(Invoice $invoice)
    {
        $invoice->load(['patient', 'doctor:id,name', 'guarantor', 'healthCard', 'items', 'payments', 'discountType:id,name,code']);
        $openRegister = CashRegister::where('status', 'open')->first();
        $refunds = Refund::where('invoice_id', $invoice->id)->latest()->get();

        return view('billing.show', compact('invoice', 'openRegister', 'refunds'));
    }

    public function print(Invoice $invoice)
    {
        $invoice->load(['patient', 'doctor:id,name', 'guarantor', 'items', 'payments']);

        return view('billing.print', ['invoice' => $invoice]);
    }

    public function printPdf(Invoice $invoice)
    {
        $invoice->load(['patient', 'doctor:id,name', 'guarantor', 'items', 'payments']);
        $pdf = Pdf::loadView('billing.print-pdf', ['invoice' => $invoice])->setPaper('a4');

        return $pdf->download($invoice->invoice_no.'.pdf');
    }

    public function receiptPdf(InvoicePayment $payment)
    {
        $payment->load(['invoice.patient', 'invoice.items']);
        $pdf = Pdf::loadView('billing.receipt-pdf', ['payment' => $payment])->setPaper('a4');

        return $pdf->download('receipt-'.$payment->id.'.pdf');
    }

    public function storePayment(Request $request, Invoice $invoice)
    {
        abort_if($invoice->status === 'cancelled', 422, 'Invoice is cancelled.');
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:cash,card,bkash,nagad,bank',
            'date' => 'required|date',
            'reference' => 'nullable|string|max:100',
            'received_by' => 'nullable|string|max:100',
        ]);

        $balance = $invoice->total - $invoice->amount_received;
        abort_if($data['amount'] > $balance + 0.001, 422, 'Amount exceeds outstanding balance.');

        $register = CashRegister::where('status', 'open')->latest('opened_at')->first();

        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'cash_register_id' => $data['method'] === 'cash' ? $register?->id : null,
            'amount' => $data['amount'],
            'method' => $data['method'],
            'reference' => $data['reference'] ?? null,
            'date' => $data['date'],
            'received_by' => $data['received_by'] ?? Auth::user()->name,
        ]);

        $invoice->amount_received = $invoice->payments()->sum('amount');
        $invoice->status = $invoice->amount_received >= $invoice->total - 0.001 ? 'paid' : 'partial';
        $invoice->save();

        return redirect()->route('billing.receipt', $payment)->with('success', 'Payment recorded.');
    }

    public function receipt(InvoicePayment $payment)
    {
        $payment->load(['invoice.patient', 'invoice.items']);

        return view('billing.receipt', ['payment' => $payment]);
    }

    // ---------- due management ----------

    public function due()
    {
        $invoices = Invoice::with('patient:id,full_name,patient_no,phone', 'guarantor:id,name,company')
            ->where('status', '!=', 'cancelled')->whereColumn('amount_received', '<', 'total')
            ->orderBy('date')->get();

        $byPatient = $invoices->groupBy('patient_id')->map(fn ($g) => [
            'patient' => $g->first()->patient,
            'count' => $g->count(),
            'due' => $g->sum(fn ($i) => $i->total - $i->amount_received),
            'oldest' => $g->min('date'),
            'guarantor' => $g->first()->guarantor,
        ])->sortByDesc('due')->values();

        return view('billing.due', compact('byPatient', 'invoices'));
    }

    /** Due aging buckets per patient. */
    public function aging()
    {
        $invoices = Invoice::with('patient:id,full_name,patient_no')->where('status', '!=', 'cancelled')
            ->whereColumn('amount_received', '<', 'total')->get();

        $buckets = ['0-30' => 0, '31-60' => 0, '61-90' => 0, '90+' => 0];
        $rows = $invoices->map(function ($i) use (&$buckets) {
            $days = Carbon::parse($i->date)->diffInDays(today());
            $bucket = $days <= 30 ? '0-30' : ($days <= 60 ? '31-60' : ($days <= 90 ? '61-90' : '90+'));
            $due = $i->total - $i->amount_received;
            $buckets[$bucket] += $due;

            return ['invoice' => $i, 'days' => $days, 'bucket' => $bucket, 'due' => $due];
        })->sortByDesc('days');

        return view('billing.aging', compact('rows', 'buckets'));
    }

    public function smsDue(Patient $patient)
    {
        $due = Invoice::where('patient_id', $patient->id)->where('status', '!=', 'cancelled')
            ->whereColumn('amount_received', '<', 'total')->sum(DB::raw('total - amount_received'));
        abort_if($due <= 0, 422, 'No outstanding due.');

        $result = SmsService::send($patient->phone, "Dear {$patient->full_name}, your outstanding hospital bill is Tk ".number_format($due, 2).'. Please clear at the billing counter. Thank you.', 'due_reminder');

        return back()->with('success', "SMS queued for {$patient->phone} (Tk ".number_format($due, 2).' due).');
    }

    // ---------- discounts ----------

    public function discounts()
    {
        $types = DiscountType::withCount(['invoices' => fn ($q) => $q->where('discount_status', 'approved')])->latest()->get();
        $pending = Invoice::with(['patient:id,full_name,patient_no', 'discountType'])->where('discount_status', 'pending')->latest()->get();

        return view('billing.discounts', compact('types', 'pending'));
    }

    public function storeDiscountType(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:30|unique:discount_types,code',
            'kind' => 'required|in:percent,fixed',
            'value' => 'required|numeric|min:0',
            'requires_approval' => 'nullable|boolean',
        ]);
        $data['requires_approval'] = $request->boolean('requires_approval');
        DiscountType::create($data);

        return back()->with('success', 'Discount type added.');
    }

    public function approveDiscount(Invoice $invoice, string $decision)
    {
        abort_unless(in_array($decision, ['approved', 'rejected']), 404);
        abort_unless($invoice->discount_status === 'pending', 422);
        $invoice->update(['discount_status' => $decision, 'approved_by' => Auth::id()]);
        $invoice->refresh();

        return back()->with('success', "Discount {$decision} for {$invoice->invoice_no}.");
    }

    public function discountReport(Request $request)
    {
        $from = $request->input('from', today()->startOfMonth()->toDateString());
        $to = $request->input('to', today()->toDateString());

        $rows = Invoice::with(['patient:id,full_name', 'discountType:id,name,code', 'creator:id,name'])
            ->whereNotNull('discount_type_id')->whereBetween('date', [$from, $to])
            ->where('discount_status', 'approved')->latest('date')->get();

        return view('billing.discount-report', compact('rows', 'from', 'to'));
    }

    // ---------- refunds ----------

    public function refunds()
    {
        $refunds = Refund::with(['invoice:id,invoice_no,total', 'patient:id,full_name,patient_no', 'requester:id,name', 'approver:id,name'])
            ->latest()->paginate(20);
        $invoices = Invoice::where('status', '!=', 'cancelled')->latest()->limit(100)->get(['id', 'invoice_no', 'patient_id', 'total', 'amount_received']);

        return view('billing.refunds', compact('refunds', 'invoices'));
    }

    public function storeRefund(Request $request)
    {
        $data = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'invoice_payment_id' => 'nullable|exists:invoice_payments,id',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:500',
            'method' => 'required|in:cash,card,bkash,nagad,bank',
        ]);

        $invoice = Invoice::findOrFail($data['invoice_id']);
        $refundable = $invoice->payments()->sum('amount');
        abort_if($data['amount'] > $refundable, 422, 'Refund exceeds amount paid on this invoice.');

        $next = Refund::count() + 1;
        Refund::create([
            'refund_no' => sprintf('REF-%04d', $next),
            'invoice_id' => $invoice->id,
            'invoice_payment_id' => $data['invoice_payment_id'] ?? null,
            'patient_id' => $invoice->patient_id,
            'amount' => $data['amount'],
            'reason' => $data['reason'],
            'method' => $data['method'],
            'status' => 'pending',
            'requested_by' => Auth::id(),
        ]);

        return back()->with('success', 'Refund request submitted for approval.');
    }

    public function refundAction(Refund $refund, string $action)
    {
        abort_unless(in_array($action, ['approve', 'process', 'reject']), 404);

        if ($action === 'approve' && $refund->status === 'pending') {
            $refund->update(['status' => 'approved', 'approved_by' => Auth::id()]);
        } elseif ($action === 'process' && $refund->status === 'approved') {
            $refund->update(['status' => 'processed', 'processed_by' => Auth::id(), 'processed_at' => now()]);
            // reduce invoice received
            $inv = $refund->invoice;
            $inv->amount_received = max(0, $inv->payments()->sum('amount') - Refund::where('invoice_id', $inv->id)->where('status', 'processed')->sum('amount'));
            $inv->status = $inv->amount_received >= $inv->total - 0.001 ? 'paid' : ($inv->amount_received > 0 ? 'partial' : 'unpaid');
            $inv->save();
        } elseif ($action === 'reject' && in_array($refund->status, ['pending', 'approved'])) {
            $refund->update(['status' => 'rejected', 'approved_by' => Auth::id()]);
        } else {
            abort(422, "Cannot {$action} a {$refund->status} refund.");
        }

        return back()->with('success', "Refund {$refund->refund_no} {$action}ed.");
    }

    public function refundReport(Request $request)
    {
        $from = $request->input('from', today()->startOfMonth()->toDateString());
        $to = $request->input('to', today()->toDateString());
        $refunds = Refund::with(['invoice:id,invoice_no', 'patient:id,full_name,patient_no'])->whereBetween('created_at', [$from, $to.' 23:59:59'])->latest()->get();

        return view('billing.refund-report', compact('refunds', 'from', 'to'));
    }

    // ---------- cash register ----------

    public function cash()
    {
        $sessions = CashRegister::with('cashier:id,name')->latest('opened_at')->paginate(15);
        $open = CashRegister::where('status', 'open')->latest('opened_at')->first();

        return view('billing.cash', compact('sessions', 'open'));
    }

    public function openRegister(Request $request)
    {
        $data = $request->validate([
            'counter' => 'required|string|max:50',
            'opening_balance' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);
        abort_if(CashRegister::where('status', 'open')->exists(), 422, 'A register is already open — close it first.');

        CashRegister::create($data + ['cashier_id' => Auth::id(), 'opened_at' => now(), 'status' => 'open']);

        return back()->with('success', "Register '{$data['counter']}' opened.");
    }

    public function closeRegister(Request $request, CashRegister $register)
    {
        abort_unless($register->status === 'open', 422);
        $data = $request->validate(['actual_closing' => 'required|numeric|min:0', 'notes' => 'nullable|string|max:500']);

        $expected = $register->expectedBalance();
        $register->update([
            'closed_at' => now(),
            'expected_closing' => $expected,
            'actual_closing' => $data['actual_closing'],
            'variance' => round($data['actual_closing'] - $expected, 2),
            'status' => 'closed',
            'notes' => trim(($register->notes ?? '').' '.($data['notes'] ?? '')),
        ]);

        return back()->with('success', 'Register closed. Expected Tk '.number_format($expected, 2).', variance Tk '.number_format($register->variance, 2).'.');
    }

    public function handover(Request $request)
    {
        $from = $request->input('from', today()->startOfMonth()->toDateString());
        $to = $request->input('to', today()->toDateString());
        $sessions = CashRegister::with('cashier:id,name')->where('status', 'closed')
            ->whereBetween('closed_at', [$from, $to.' 23:59:59'])->latest('closed_at')->get();

        return view('billing.handover', compact('sessions', 'from', 'to'));
    }

    // ---------- financial reports ----------

    public function reports(Request $request)
    {
        $from = $request->input('from', today()->startOfMonth()->toDateString());
        $to = $request->input('to', today()->toDateString());
        $report = $request->input('report', 'daily');

        $data = match ($report) {
            'daily' => $this->reportDaily($from, $to),
            'department' => $this->reportDepartment($from, $to),
            'doctor' => $this->reportDoctor($from, $to),
            'monthly' => $this->reportMonthly($from, $to),
            'pl' => $this->reportPL($from, $to),
            'balance' => $this->reportBalance($from, $to),
            'cashflow' => $this->reportCashflow($from, $to),
            'tax' => $this->reportTax($from, $to),
            default => $this->reportDaily($from, $to),
        };

        if ($request->boolean('export')) {
            return $this->exportCsv($report, $data, $from, $to);
        }
        if ($request->boolean('pdf')) {
            $pdf = Pdf::loadView('billing.report-pdf',
                $data + ['report' => $report, 'from' => $from, 'to' => $to])->setPaper('a4', 'landscape');

            return $pdf->download("billing-{$report}-{$from}-{$to}.pdf");
        }

        return view('billing.reports', $data + ['report' => $report, 'from' => $from, 'to' => $to]);
    }

    private function paymentsBetween($from, $to)
    {
        return InvoicePayment::whereBetween('date', [$from, $to]);
    }

    private function reportDaily($from, $to)
    {
        $byMethod = $this->paymentsBetween($from, $to)->select('method', DB::raw('sum(amount) t'), DB::raw('count(*) c'))->groupBy('method')->get();
        $invoices = Invoice::whereBetween('date', [$from, $to])->where('status', '!=', 'cancelled')->get();
        $daily = InvoicePayment::whereBetween('date', [$from, $to])->select('date', DB::raw('sum(amount) t'))->groupBy('date')->orderBy('date')->get();

        return ['title' => 'Daily Collection', 'byMethod' => $byMethod, 'invoiced' => $invoices->sum('total'), 'received' => $byMethod->sum('t'), 'count' => $this->paymentsBetween($from, $to)->count(), 'daily' => $daily];
    }

    private function reportDepartment($from, $to)
    {
        $rows = Invoice::whereBetween('date', [$from, $to])->where('status', '!=', 'cancelled')
            ->select('service_type', DB::raw('sum(total) t'), DB::raw('count(*) c'))->groupBy('service_type')->get()
            ->map(fn ($r) => ['head' => self::SERVICE_TYPES[$r->service_type] ?? ucfirst($r->service_type), 'total' => $r->t, 'count' => $r->c]);

        return ['title' => 'Department-wise Revenue', 'rows' => $rows];
    }

    private function reportDoctor($from, $to)
    {
        $rows = Invoice::with('doctor:id,name')->whereBetween('date', [$from, $to])->where('status', '!=', 'cancelled')
            ->whereNotNull('doctor_id')->get()
            ->groupBy('doctor_id')->map(fn ($g) => [
                'doctor' => $g->first()->doctor?->name ?? '—',
                'total' => $g->sum('total'), 'received' => $g->sum('amount_received'), 'count' => $g->count(),
            ])->sortByDesc('total')->values();

        return ['title' => 'Doctor-wise Collection', 'rows' => $rows];
    }

    private function reportMonthly($from, $to)
    {
        $rows = InvoicePayment::whereBetween('date', [$from, $to])->select(DB::raw('strftime("%Y-%m", date) m'), DB::raw('sum(amount) t'))->groupBy('m')->orderBy('m')->get();
        $expense = VoucherEntry::whereHas('voucher', fn ($q) => $q->where('type', 'payment')->whereBetween('date', [$from, $to]))->select(DB::raw('strftime("%Y-%m", vouchers.date) m'), DB::raw('sum(debit) t'))->join('vouchers', 'vouchers.id', '=', 'voucher_entries.voucher_id')->groupBy('m')->orderBy('m')->pluck('t', 'm');

        return ['title' => 'Monthly Income vs Expense', 'rows' => $rows, 'expense' => $expense];
    }

    private function ledger($from, $to)
    {
        return VoucherEntry::with(['voucher:id,type,date,voucher_no', 'accountHead:id,name,type'])
            ->whereHas('voucher', fn ($q) => $q->where('status', 'posted')->whereBetween('date', [$from, $to]))
            ->get();
    }

    private function reportPL($from, $to)
    {
        $entries = $this->ledger($from, $to);
        $income = $entries->where('accountHead.type', 'income')->groupBy('account_head_id')
            ->map(fn ($g) => ['name' => $g->first()->accountHead->name, 'amount' => $g->sum('credit') - $g->sum('debit')])->sortByDesc('amount')->values();
        $expense = $entries->where('accountHead.type', 'expense')->groupBy('account_head_id')
            ->map(fn ($g) => ['name' => $g->first()->accountHead->name, 'amount' => $g->sum('debit') - $g->sum('credit')])->sortByDesc('amount')->values();

        return ['title' => 'Profit & Loss', 'income' => $income, 'expense' => $expense,
            'totalIncome' => $income->sum('amount'), 'totalExpense' => $expense->sum('amount')];
    }

    private function reportBalance($from, $to)
    {
        // Cumulative position: all posted entries up to `to` (opening + movement)
        $entries = VoucherEntry::with(['voucher:id,type,date,voucher_no', 'accountHead:id,name,type'])
            ->whereHas('voucher', fn ($q) => $q->where('status', 'posted')->whereDate('date', '<=', $to))
            ->get();
        $rows = $entries->groupBy('account_head_id')->map(fn ($g) => [
            'name' => $g->first()->accountHead->name, 'type' => $g->first()->accountHead->type,
            'debit' => $g->sum('debit'), 'credit' => $g->sum('credit'),
        ])->values();

        return ['title' => 'Balance Sheet (cumulative as of '.Carbon::parse($to)->format('d M Y').')', 'rows' => $rows];
    }

    private function reportCashflow($from, $to)
    {
        // Cash-only view: physical cash receipts minus cash refunds & payment vouchers
        $inflows = ['cash' => (float) $this->paymentsBetween($from, $to)->where('method', 'cash')->sum('amount')];
        $outflows = (float) VoucherEntry::whereHas('voucher', fn ($q) => $q->where('type', 'payment')->where('status', 'posted')->whereBetween('date', [$from, $to]))->sum('debit');

        return ['title' => 'Cash Flow', 'inflows' => collect($inflows)->filter(), 'outflows' => $outflows, 'net' => $inflows['cash'] - $outflows];
    }

    private function reportTax($from, $to)
    {
        $rows = Invoice::whereBetween('date', [$from, $to])->where('status', '!=', 'cancelled')
            ->select(DB::raw('strftime("%Y-%m", date) m'), DB::raw('sum(tax) t'), DB::raw('count(*) c'))->groupBy('m')->orderBy('m')->get();
        $itemTax = InvoiceItem::whereHas('invoice', fn ($q) => $q->whereBetween('date', [$from, $to])->where('status', '!=', 'cancelled'))->sum('tax');

        return ['title' => 'Tax Report', 'rows' => $rows, 'totalTax' => $rows->sum('t') + $itemTax];
    }

    private function exportCsv(string $report, array $data, string $from, string $to)
    {
        $rows = [];
        if (isset($data['rows'])) {
            foreach ($data['rows'] as $r) {
                $rows[] = is_array($r) ? $r : ['row' => json_encode($r)];
            }
        }
        $headers = $rows ? array_keys($rows[0]) : ['report', 'from', 'to'];

        return response()->streamDownload(function () use ($headers, $rows, $report, $from, $to) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_merge(['report' => $report, 'from' => $from, 'to' => $to], $headers));
            foreach ($rows as $r) {
                fputcsv($out, array_map(fn ($v) => is_scalar($v) ? $v : json_encode($v), $r));
            }
            fclose($out);
        }, "billing-{$report}-{$from}-{$to}.csv", ['Content-Type' => 'text/csv']);
    }
}
