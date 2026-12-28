<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\DischargeSummary;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LabOrder;
use App\Models\OpdToken;
use App\Models\Patient;
use App\Models\PaymentTransaction;
use App\Models\PortalNotification;
use App\Models\PortalRequest;
use App\Models\PortalUser;
use App\Models\Visit;
use App\Services\Payments\Gateways\NagadGateway;
use App\Services\Payments\PaymentManager;
use BaconQrCode\Renderer\Image\Svg;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PortalController extends Controller
{
    // ---------- helpers ----------

    private function user(): PortalUser
    {
        return Auth::guard('portal')->user();
    }

    private function memberIds(Request $request): array
    {
        $ids = $this->user()->allPatients()->pluck('id')->all();
        $sel = (int) $request->session()->get('portal_member_id', $this->user()->patient_id);

        return in_array($sel, $ids) ? [$sel] : $ids;
    }

    private function memberId(Request $request): int
    {
        return $this->memberIds($request)[0];
    }

    private function setMember(Request $request): void
    {
        $member = (int) $request->input('member');
        if (in_array($member, $this->user()->allPatients()->pluck('id')->all())) {
            $request->session()->put('portal_member_id', $member);
        }
    }

    // ---------- dashboard ----------

    public function dashboard(Request $request)
    {
        $user = $this->user();
        $memberId = $this->memberId($request);
        $ids = $this->memberIds($request);

        $upcoming = Appointment::with('doctor:id,name,specialization')
            ->whereIn('patient_id', $ids)
            ->where('appointment_date', '>=', today())
            ->where('status', 'scheduled')
            ->orderBy('appointment_date')->orderBy('time')->limit(5)->get();

        $todayToken = OpdToken::with('doctor:id,name')
            ->where('patient_id', $memberId)->where('date', today()->toDateString())
            ->latest('id')->first();

        $dues = Invoice::whereIn('patient_id', $ids)
            ->where('status', '!=', 'paid')
            ->get(['id', 'invoice_no', 'total', 'amount_received', 'discount', 'date', 'patient_id']);
        $dueTotal = $dues->sum(fn ($i) => max(0, $i->total - $i->amount_received - ($i->discount ?? 0)));

        $notifications = $user->notifications()->latest()->limit(8)->get();
        $unread = $user->notifications()->whereNull('read_at')->count();

        return view('portal.dashboard', compact('user', 'memberId', 'upcoming', 'todayToken', 'dues', 'dueTotal', 'notifications', 'unread'));
    }

    public function switchMember(Request $request)
    {
        $this->setMember($request);

        return back();
    }

    // ---------- appointments ----------

    public function appointments(Request $request)
    {
        $this->setMember($request);
        $ids = $this->memberIds($request);
        $appointments = Appointment::with('doctor:id,name,specialization,consultation_fee', 'patient:id,patient_no,full_name')
            ->whereIn('patient_id', $ids)
            ->orderByDesc('appointment_date')->orderByDesc('id')->paginate(15);

        return view('portal.appointments', ['appointments' => $appointments, 'memberId' => $this->memberId($request)]);
    }

    public function bookForm(Request $request)
    {
        $this->setMember($request);
        $doctors = Doctor::where('status', 'active')->orderBy('name')->get(['id', 'name', 'specialization', 'consultation_fee', 'department_id']);

        return view('portal.book', ['doctors' => $doctors, 'memberId' => $this->memberId($request)]);
    }

    public function book(Request $request)
    {
        $this->setMember($request);
        $data = $request->validate([
            'patient_id' => 'required|integer',
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'time' => 'nullable|string|max:10',
            'type' => 'required|in:consultation,follow_up,teleconsult',
            'notes' => 'nullable|string|max:1000',
        ]);

        abort_unless(in_array((int) $data['patient_id'], $this->user()->allPatients()->pluck('id')->all()), 403);

        $appointment = Appointment::create([
            'patient_id' => $data['patient_id'],
            'doctor_id' => $data['doctor_id'],
            'appointment_date' => $data['appointment_date'],
            'time' => $data['time'],
            'type' => $data['type'],
            'status' => 'scheduled',
            'notes' => trim(($data['notes'] ?? '').' [Booked via Patient Portal]'),
        ]);

        // Sync into today's OPD queue immediately if booking is for today
        if ($appointment->appointment_date->isToday()) {
            $last = OpdToken::where('date', today())->max('id');
            OpdToken::create([
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $appointment->doctor_id,
                'department_id' => Doctor::find($appointment->doctor_id)?->department_id,
                'date' => today(),
                'token_no' => 'TOK-'.str_pad($last + 1, 4, '0', STR_PAD_LEFT),
                'status' => 'waiting',
            ]);
        }

        $doctor = Doctor::find($data['doctor_id']);
        PortalUser::notifyPatient(
            $appointment->patient_id,
            'appointment_confirmed',
            'Appointment Confirmed',
            "Dr. {$doctor->name} on {$appointment->appointment_date->format('d M Y')}".($appointment->time ? " at {$appointment->time}" : ''),
            route('portal.appointments')
        );

        return redirect()->route('portal.appointments')->with('success', 'Appointment booked successfully.');
    }

    public function cancelAppointment(Appointment $appointment)
    {
        abort_unless(in_array($appointment->patient_id, $this->user()->allPatients()->pluck('id')->all()), 403);
        $appointment->update(['status' => 'cancelled']);

        PortalUser::notifyPatient($appointment->patient_id, 'general', 'Appointment Cancelled',
            'Your appointment with Dr. '.($appointment->doctor?->name ?? '')." on {$appointment->appointment_date->format('d M Y')} was cancelled.");

        return back()->with('success', 'Appointment cancelled.');
    }

    // ---------- reports ----------

    public function reports(Request $request)
    {
        $this->setMember($request);
        $ids = $this->memberIds($request);
        $orders = LabOrder::with(['patient:id,patient_no,full_name', 'doctor:id,name', 'items.labTest:id,name,unit', 'results.labTest:id,name,unit'])
            ->whereIn('patient_id', $ids)
            ->whereIn('status', ['result_received', 'completed', 'delivered', 'verified'])
            ->orderByDesc('order_date')->orderByDesc('id')->paginate(15);

        return view('portal.reports', ['orders' => $orders, 'memberId' => $this->memberId($request)]);
    }

    public function report(LabOrder $labOrder)
    {
        abort_unless(in_array($labOrder->patient_id, $this->user()->allPatients()->pluck('id')->all()), 403);
        abort_unless(in_array($labOrder->status, ['result_received', 'completed', 'delivered', 'verified']), 404);

        $labOrder->load(['patient', 'doctor.department', 'items.labTest', 'results.labTest']);

        return view('portal.report-print', compact('labOrder'));
    }

    // ---------- prescriptions ----------

    public function prescriptions(Request $request)
    {
        $this->setMember($request);
        $ids = $this->memberIds($request);
        $visits = Visit::with(['patient:id,patient_no,full_name', 'doctor:id,name', 'prescriptionItems.medicine:id,name'])
            ->whereIn('patient_id', $ids)
            ->where('queue_status', 'done')
            ->orderByDesc('visit_date')->orderByDesc('id')->paginate(15);

        return view('portal.prescriptions', ['visits' => $visits, 'memberId' => $this->memberId($request)]);
    }

    // ---------- billing ----------

    public function bills(Request $request)
    {
        $this->setMember($request);
        $ids = $this->memberIds($request);
        $invoices = Invoice::with('patient:id,patient_no,full_name')
            ->whereIn('patient_id', $ids)
            ->orderByDesc('date')->orderByDesc('id')->paginate(15);

        return view('portal.bills', ['invoices' => $invoices, 'memberId' => $this->memberId($request)]);
    }

    public function payForm(Invoice $invoice)
    {
        abort_unless(in_array($invoice->patient_id, $this->user()->allPatients()->pluck('id')->all()), 403);
        $balance = max(0, $invoice->total - $invoice->amount_received - ($invoice->discount ?? 0));
        abort_if($balance <= 0, 404);

        return view('portal.pay', compact('invoice', 'balance'));
    }

    public function pay(Request $request, Invoice $invoice)
    {
        abort_unless(in_array($invoice->patient_id, $this->user()->allPatients()->pluck('id')->all()), 403);

        $data = $request->validate([
            'method' => 'required|in:bkash,nagad,card,cocket',
            'amount' => 'required|numeric|min:1',
            'phone' => 'nullable|string|max:30',
        ]);

        $balance = max(0, $invoice->total - $invoice->amount_received - ($invoice->discount ?? 0));
        $amount = min((float) $data['amount'], $balance);
        abort_if($amount <= 0, 422, 'Nothing due on this invoice.');

        $gateway = PaymentManager::resolve($data['method']);
        $realGateway = $gateway->name() !== 'simulated';

        try {
            $session = $gateway->initiate($invoice, $amount, $this->user());
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['method' => 'Gateway error: '.$e->getMessage().' — try again or pay at reception.']);
        }

        // Instant settlement (simulated gateway or gateway that settles inline)
        if (isset($session['instant'])) {
            $txnId = $session['instant']['txn_id'];
            $txn = $gateway->record($invoice, $this->user(), $amount, 'success', $txnId, $session['instant']['raw'] ?? null);
            $this->applyPayment($invoice, $amount, $data['method'], $txnId, $data['phone'] ?? null);

            return redirect()->route('portal.bills.receipt', $invoice)->with('success', "Payment of Tk {$amount} successful ({$gateway->name()}).");
        }

        // Redirect to hosted checkout — record pending txn so callback can reconcile
        $txn = $gateway->record($invoice, $this->user(), $amount, 'pending', $session['txn_id'] ?? null, [
            'redirect' => $session['redirect'], 'extra' => $session['order_token'] ?? null, 'method' => $data['method'],
        ]);

        return redirect()->away($session['redirect']);
    }

    /** Gateway return URL — verify with gateway, then settle the invoice. */
    public function payCallback(Request $request, string $gatewayName, ?string $result = null)
    {
        $gateway = PaymentManager::gateway($gatewayName === 'sslcommerz' ? 'card' : $gatewayName);
        abort_unless(in_array($gateway->name(), ['bkash', 'nagad', 'sslcommerz'], true), 404);

        // Find the pending transaction this callback belongs to
        $txnId = $request->query('paymentID') ?? $request->query('tran_id') ?? $request->query('payment_ref_id');
        $txn = PaymentTransaction::where('gateway', $gateway->name())->where('status', 'pending')
            ->when($txnId, fn ($q) => $q->where('txn_id', $txnId))
            ->latest()->first();

        if (! $txn) {
            return redirect()->route('portal.bills')->with('error', 'Payment session not found or already processed.');
        }

        // Nagad needs its stored order token for server-side verify
        if ($gateway instanceof NagadGateway && ($txn->payload['extra'] ?? null)) {
            $v = $gateway->verify($txn->payload['extra']);
            $result = [
                'status' => ($v['status'] ?? '') === 'Success' ? 'success' : 'failed',
                'txn_id' => $txn->txn_id,
                'amount' => (float) $txn->amount,
                'currency' => 'BDT',
                'raw' => $v,
            ];
        } else {
            $result = $gateway->handleCallback($request);
        }

        if (($result['status'] ?? '') !== 'success') {
            $txn->update(['status' => 'failed', 'payload' => array_merge($txn->payload ?? [], ['callback' => $result['raw'] ?? []])]);

            return redirect()->route('portal.bills')->with('error', ucfirst($gateway->name()).' payment failed or was cancelled.');
        }

        $invoice = $txn->invoice;
        $txn->update(['status' => 'success', 'paid_at' => now(), 'payload' => array_merge($txn->payload ?? [], ['callback' => $result['raw'] ?? []])]);
        $this->applyPayment($invoice, (float) $txn->amount, $txn->payload['method'] ?? $gateway->name(), $txn->txn_id, null);

        PortalUser::notifyPatient(
            $invoice->patient_id, 'payment_receipt',
            'Payment Received',
            "Tk {$txn->amount} paid for invoice {$invoice->invoice_no} via {$gateway->name()} (ref {$txn->txn_id}).",
            route('portal.bills')
        );

        return redirect()->route('portal.bills.receipt', $invoice)->with('success', "Payment of Tk {$txn->amount} successful.");
    }

    private function applyPayment(Invoice $invoice, float $amount, string $method, string $txnRef, ?string $phone): void
    {
        DB::transaction(function () use ($invoice, $amount, $method, $txnRef, $phone) {
            InvoicePayment::create([
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'method' => 'portal_'.$method,
                'date' => today(),
                'received_by' => "Online {$method} {$txnRef}".($phone ? " ({$phone})" : ''),
            ]);
            $invoice->increment('amount_received', $amount);
            $newBalance = max(0, $invoice->fresh()->total - $invoice->amount_received - ($invoice->discount ?? 0));
            $invoice->update(['status' => $newBalance <= 0 ? 'paid' : 'partial']);
        });

        PortalUser::notifyPatient(
            $invoice->patient_id, 'payment_receipt',
            'Payment Received',
            "Tk {$amount} paid for invoice {$invoice->invoice_no} via {$method} (ref {$txnRef}). Balance: Tk ".max(0, $invoice->fresh()->total - $invoice->amount_received - ($invoice->discount ?? 0)),
            route('portal.bills')
        );
    }

    /** Register/refresh the device push token (FCM) for this portal account. */
    public function deviceToken(Request $request)
    {
        $data = $request->validate(['device_token' => 'required|string|max:512']);
        $this->user()->update(['device_token' => $data['device_token']]);

        return response()->json(['ok' => true]);
    }

    public function receipt(Invoice $invoice)
    {
        abort_unless(in_array($invoice->patient_id, $this->user()->allPatients()->pluck('id')->all()), 403);
        $invoice->load(['patient', 'payments' => fn ($q) => $q->latest()]);

        return view('portal.receipt-print', compact('invoice'));
    }

    // ---------- IPD ----------

    public function ipd(Request $request)
    {
        $this->setMember($request);
        $ids = $this->memberIds($request);
        $admissions = Admission::with(['patient:id,patient_no,full_name', 'doctor:id,name', 'ward:id,name', 'bed:id,bed_no'])
            ->whereIn('patient_id', $ids)
            ->orderByDesc('admission_date')->get();

        $summaries = DischargeSummary::whereIn('patient_id', $ids)->orderByDesc('id')->get();
        $ipdInvoices = Invoice::with('items')
            ->whereIn('patient_id', $ids)->whereNotNull('admission_id')->get();

        $memberId = $this->memberId($request);

        return view('portal.ipd', compact('admissions', 'summaries', 'ipdInvoices', 'memberId'));
    }

    // ---------- requests (refill / doctor message) ----------

    public function requests(Request $request)
    {
        $this->setMember($request);
        $requests = $this->user()->requests()
            ->whereIn('patient_id', $this->user()->allPatients()->pluck('id'))
            ->with('patient:id,full_name')->latest()->paginate(15);

        $memberId = $this->memberId($request);

        return view('portal.requests', compact('requests', 'memberId'));
    }

    public function storeRequest(Request $request)
    {
        $this->setMember($request);
        $data = $request->validate([
            'patient_id' => 'required|integer',
            'type' => 'required|in:refill,message',
            'subject' => 'nullable|string|max:150',
            'body' => 'required|string|max:2000',
        ]);

        abort_unless(in_array((int) $data['patient_id'], $this->user()->allPatients()->pluck('id')->all()), 403);

        PortalRequest::create([
            'portal_user_id' => $this->user()->id,
            'patient_id' => $data['patient_id'],
            'type' => $data['type'],
            'subject' => $data['subject'],
            'body' => $data['body'],
            'status' => 'new',
        ]);

        return back()->with('success', $data['type'] === 'refill' ? 'Refill request submitted to the pharmacy.' : 'Message sent to your care team.');
    }

    // ---------- notifications ----------

    public function notifications(Request $request)
    {
        $notifications = $this->user()->notifications()->latest()->paginate(20);

        return view('portal.notifications', compact('notifications'));
    }

    public function readNotification(PortalNotification $notification)
    {
        abort_unless($notification->portal_user_id === $this->user()->id, 403);
        $notification->update(['read_at' => now()]);

        return $notification->link ? redirect($notification->link) : back();
    }

    public function readAllNotifications()
    {
        $this->user()->notifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked read.');
    }

    // ---------- profile & family ----------

    public function profile()
    {
        return view('portal.profile', ['user' => $this->user()->load('primaryPatient', 'patients')]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:150|unique:portal_users,email,'.$this->user()->id,
            'phone' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $user = $this->user();
        $user->fill(collect($data)->except('password')->filter()->all());
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('success', 'Profile updated.');
    }

    public function addFamily(Request $request)
    {
        $data = $request->validate([
            'patient_no' => 'required|exists:patients,patient_no',
            'relation' => 'required|in:self,spouse,child,parent,sibling,other',
        ]);

        $patient = Patient::where('patient_no', $data['patient_no'])->firstOrFail();
        $user = $this->user();

        abort_if($patient->id === $user->patient_id, 422, 'That is your own UHID.');
        abort_if($user->patients()->where('patients.id', $patient->id)->exists(), 422, 'Already linked.');

        $user->patients()->attach($patient->id, ['relation' => $data['relation']]);

        return back()->with('success', "Linked {$patient->full_name} ({$patient->patient_no}) to your account.");
    }

    public function removeFamily(Patient $patient)
    {
        $this->user()->patients()->detach($patient->id);

        return back()->with('success', 'Family member unlinked.');
    }

    // ---------- QR check-in ----------

    public function qr()
    {
        $user = $this->user();
        $patient = Patient::find($this->memberId(request()));
        $url = route('portal.checkin', $patient->patient_no);

        $renderer = new Svg(220, 4);
        $svg = (new Writer($renderer))->writeString($url);

        $token = OpdToken::where('patient_id', $patient->id)->where('date', today())->latest('id')->first();

        return view('portal.qr', compact('svg', 'patient', 'url', 'token'));
    }

    // ---------- public quick check-in (reception scan target) ----------

    public function checkinForm(string $patientNo)
    {
        $patient = Patient::where('patient_no', $patientNo)->firstOrFail();
        $token = OpdToken::with('doctor:id,name')->where('patient_id', $patient->id)->where('date', today())->latest('id')->first();

        return view('portal.checkin', compact('patient', 'token'));
    }

    public function checkin(string $patientNo)
    {
        $patient = Patient::where('patient_no', $patientNo)->firstOrFail();
        $token = OpdToken::where('patient_id', $patient->id)->where('date', today())->latest('id')->first();

        if (! $token) {
            return redirect()->route('portal.checkin.form', $patientNo)
                ->with('error', 'No OPD token found for today. Please book an appointment first.');
        }

        return view('portal.checkin', compact('patient', 'token'))
            ->with('success', "Checked in — Token {$token->token_no} with Dr. ".($token->doctor->name ?? ''));
    }
}
