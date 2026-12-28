<?php

namespace App\Services;

use App\Http\Controllers\BillingController;
use App\Models\Admission;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\ServiceStatusDefinition;
use App\Models\ServiceStatusEvent;
use App\Models\TrackingOtp;
use App\Models\TrackingToken;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Centralized search + status tracking for the public Medical Services Status portal.
 * Identifier types: MR No (patient_no), Sample ID (lab_orders.order_no),
 * Money Receipt No (invoice_payments.receipt_no, invoice_no accepted as fallback).
 */
class MedicalServiceTrackingService
{
    /** lab_orders.status → workflow status code */
    private const LAB_STATUS_MAP = [
        'ordered' => 'order_received',
        'pending' => 'order_received',
        'awaiting_sample' => 'sample_collection_pending',
        'collected' => 'sample_collected',
        'sent' => 'sample_received_in_lab',
        'in_progress' => 'processing',
        'processing' => 'processing',
        'result_received' => 'under_verification',
        'completed' => 'report_ready',
        'verified' => 'report_ready',
        'delivered' => 'report_delivered',
        'on_hold' => 'on_hold',
        'rejected' => 'rejected_sample',
        'recollection' => 'recollection_required',
        'cancelled' => 'cancelled',
    ];

    public static function detectType(string $input): ?string
    {
        $v = strtoupper(trim($input));
        if (preg_match('/^PAT-\d+$/', $v) || preg_match('/^\d{3,}$/', $v)) {
            return 'mr';
        }
        if (str_starts_with($v, 'LAB-')) {
            return 'sample';
        }
        if (preg_match('/^(RCP|INV)-/', $v)) {
            return 'receipt';
        }

        return null;
    }

    /** @return array{type:?string, cards:array, error:?string} */
    public static function search(string $input): array
    {
        $input = trim($input);
        $type = self::detectType($input);
        if (! $type) {
            // Fallback: try every identifier space
            foreach (['mr', 'sample', 'receipt'] as $t) {
                $cards = self::cardsFor($t, $input);
                if ($cards) {
                    return ['type' => $t, 'cards' => $cards, 'error' => null];
                }
            }

            return ['type' => null, 'cards' => [], 'error' => 'Unrecognized identifier format. Use MR No (PAT-…), Sample ID (LAB-…) or Receipt No (RCP-…).'];
        }

        $cards = self::cardsFor($type, $input);
        if (! $cards) {
            return ['type' => $type, 'cards' => [], 'error' => 'No records found for this identifier. Please check and try again.'];
        }

        return ['type' => $type, 'cards' => $cards, 'error' => null];
    }

    private static function cardsFor(string $type, string $input): array
    {
        return match ($type) {
            'mr' => self::mrCards($input),
            'sample' => self::sampleCards($input),
            'receipt' => self::receiptCards($input),
            default => [],
        };
    }

    // ---------- MR No ----------

    private static function mrCards(string $input): array
    {
        $patient = Patient::where('patient_no', strtoupper($input))->orWhere('patient_no', $input)->first();
        if (! $patient) {
            return [];
        }

        $cards = [];
        foreach (LabOrder::with(['items.labTest:id,name', 'results'])->where('patient_id', $patient->id)->latest('order_date')->get() as $o) {
            $c = self::labCard($o, $patient);
            $c['_patient'] = $patient;
            $cards[] = $c;
        }
        foreach (Invoice::with('items')->where('patient_id', $patient->id)->latest('date')->get() as $inv) {
            $cards[] = [
                'kind' => 'invoice', 'ref' => $inv->invoice_no, 'masked_ref' => self::maskNo($inv->invoice_no),
                'title' => 'Invoice — '.self::serviceLabel($inv->service_type),
                'date' => $inv->date?->format('d M Y'), 'status_code' => $inv->status,
                'status_label' => ucfirst($inv->status), 'timeline' => null, 'report' => null,
                'detail' => 'Total '.number_format($inv->total, 2).' · Paid '.number_format($inv->amount_received, 2),
                '_patient' => $patient,
            ];
        }
        foreach (Visit::where('patient_id', $patient->id)->latest('visit_date')->limit(10)->get() as $v) {
            $cards[] = [
                'kind' => 'visit', 'ref' => 'VIS-'.$v->id, 'masked_ref' => 'VIS-***'.substr((string) $v->id, -2),
                'title' => 'Consultation visit', 'date' => $v->visit_date?->format('d M Y'),
                'status_code' => $v->queue_status ?: 'completed', 'status_label' => ucfirst($v->queue_status ?: 'completed'),
                'timeline' => null, 'report' => null, 'detail' => null, '_patient' => $patient,
            ];
        }
        foreach (Admission::where('patient_id', $patient->id)->latest('admission_date')->get() as $a) {
            $cards[] = [
                'kind' => 'admission', 'ref' => 'ADM-'.$a->id, 'masked_ref' => 'ADM-***'.substr((string) $a->id, -2),
                'title' => 'IPD Admission', 'date' => $a->admission_date?->format('d M Y'),
                'status_code' => $a->status, 'status_label' => ucfirst($a->status),
                'timeline' => null, 'report' => null, 'detail' => $a->discharge_date ? 'Discharged '.$a->discharge_date->format('d M Y') : 'Admitted '.$a->admission_date?->format('d M Y'),
                '_patient' => $patient,
            ];
        }

        return $cards;
    }

    // ---------- Sample ID (lab order) ----------

    private static function sampleCards(string $input): array
    {
        $order = LabOrder::with(['patient:id,full_name,patient_no', 'items.labTest:id,name', 'results'])->where('order_no', strtoupper($input))->first();

        return $order ? [self::labCard($order, $order->patient)] : [];
    }

    private static function labCard(LabOrder $o, ?Patient $patient): array
    {
        $tests = $o->items->map(fn ($i) => $i->labTest?->name ?? 'Test')->implode(', ');
        $code = self::LAB_STATUS_MAP[$o->status] ?? 'order_received';

        return [
            'kind' => 'lab_order', 'ref' => $o->order_no, 'masked_ref' => self::maskNo($o->order_no),
            'title' => 'Laboratory — '.$tests,
            'date' => $o->order_date?->format('d M Y'),
            'status_code' => $code,
            'status_label' => self::statusName($code),
            'exception' => self::isException($code),
            'timeline' => self::labTimeline($o),
            'report' => in_array($code, ['report_ready', 'report_delivered']) ? ['order_id' => $o->id] : null,
            'detail' => $tests.' · Ordered '.($o->order_date?->format('d M Y') ?? '—'),
            '_order' => $o, '_patient' => $patient,
        ];
    }

    /** Ordered timeline steps for a lab order — rank/evidence-based. */
    private static function labTimeline(LabOrder $o): array
    {
        $code = self::LAB_STATUS_MAP[$o->status] ?? 'order_received';
        $defs = ServiceStatusDefinition::active()->orderBy('sort_order')->get()
            ->filter(fn ($d) => ! $d->is_exception && in_array('lab_order', $d->applies_to ?? []))
            ->values();

        // Furthest evidenced progress rank
        $evidence = ['order_received' => true];
        if ($o->collected_at) {
            $evidence['sample_collected'] = true;
        }
        if (in_array($o->status, ['sent', 'in_progress', 'processing', 'result_received', 'completed', 'delivered', 'verified'])) {
            $evidence['sample_received_in_lab'] = $evidence['processing'] = true;
        }
        if ($o->results->isNotEmpty()) {
            $evidence['under_verification'] = true;
        }
        if (in_array($o->status, ['completed', 'delivered', 'verified'])) {
            $evidence['report_ready'] = true;
        }
        if ($o->status === 'delivered') {
            $evidence['report_delivered'] = true;
        }
        // payment_confirmed: an invoice referencing this order no. that is paid/partial
        if (Invoice::where('notes', 'like', '%'.$o->order_no.'%')->whereIn('status', ['paid', 'partial'])->exists()
            || InvoicePayment::whereHas('invoice', fn ($q) => $q->where('notes', 'like', '%'.$o->order_no.'%'))->exists()) {
            $evidence['payment_confirmed'] = true;
        }

        $progress = 0;
        foreach ($defs as $i => $d) {
            if (isset($evidence[$d->code])) {
                $progress = max($progress, $i);
            }
        }

        $steps = [];
        foreach ($defs as $i => $d) {
            $isCurrent = $d->code === $code && ! self::isException($code);
            $steps[] = [
                'code' => $d->code, 'name' => $d->name, 'color' => $d->color,
                'state' => $isCurrent ? 'current' : ($i <= $progress ? 'done' : 'pending'),
                'at' => self::stepTimestamp($o, $d->code),
            ];
        }

        if (self::isException($code)) {
            $steps[] = ['code' => $code, 'name' => self::statusName($code), 'color' => '#dc2626',
                'state' => 'current', 'at' => $o->updated_at];
        }

        return $steps;
    }

    private static function stepTimestamp(LabOrder $o, string $code)
    {
        return match ($code) {
            'order_received' => $o->order_date,
            'sample_collected' => $o->collected_at,
            'under_verification' => $o->results->max('tested_at') ? Carbon::parse($o->results->max('tested_at')) : null,
            'report_ready', 'report_delivered' => in_array($o->status, ['completed', 'delivered', 'verified']) ? $o->updated_at : null,
            default => null,
        };
    }

    // ---------- Receipt No ----------

    private static function receiptCards(string $input): array
    {
        $v = strtoupper(trim($input));
        $payment = InvoicePayment::with(['invoice.patient:id,full_name,patient_no', 'invoice.items', 'invoice.doctor:id,name'])
            ->where('receipt_no', $v)->first();

        if (! $payment && str_starts_with($v, 'INV-')) {
            $inv = Invoice::with(['patient:id,full_name,patient_no', 'items', 'payments', 'doctor:id,name'])->where('invoice_no', $v)->first();
            if ($inv) {
                return [self::invoiceCard($inv)];
            }
        }
        if (! $payment) {
            return [];
        }

        return [self::paymentCard($payment)];
    }

    private static function paymentCard(InvoicePayment $p): array
    {
        $inv = $p->invoice;
        $services = $inv?->items->map(fn ($i) => $i->description)->take(3)->implode(', ');

        return [
            'kind' => 'receipt', 'ref' => $p->receipt_no, 'masked_ref' => self::maskNo($p->receipt_no),
            'title' => 'Payment Receipt — '.($inv->invoice_no ?? ''),
            'date' => $p->date?->format('d M Y'),
            'status_code' => $inv && $inv->status === 'paid' ? 'paid' : ($inv?->status === 'partial' ? 'partial' : 'unpaid'),
            'status_label' => $inv ? 'Invoice '.ucfirst($inv->status) : 'Paid',
            'timeline' => null, 'report' => null,
            'detail' => 'Amount '.number_format($p->amount, 2).' via '.ucfirst($p->method)
                .($services ? ' · '.$services.($inv->items->count() > 3 ? '…' : '') : ''),
            '_patient' => $inv?->patient,
        ];
    }

    private static function invoiceCard(Invoice $inv): array
    {
        $services = $inv->items->map(fn ($i) => $i->description)->take(3)->implode(', ');

        return [
            'kind' => 'receipt', 'ref' => $inv->invoice_no, 'masked_ref' => self::maskNo($inv->invoice_no),
            'title' => 'Invoice — '.self::serviceLabel($inv->service_type),
            'date' => $inv->date?->format('d M Y'),
            'status_code' => $inv->status,
            'status_label' => 'Invoice '.ucfirst($inv->status),
            'timeline' => null, 'report' => null,
            'detail' => 'Total '.number_format($inv->total, 2).' · '.$services,
            '_patient' => $inv->patient,
        ];
    }

    // ---------- masking / labels ----------

    public static function maskName(?string $name): string
    {
        if (! $name) {
            return '—';
        }
        $parts = preg_split('/\s+/', trim($name));
        $first = array_shift($parts);

        return $first.($parts ? ' '.strtoupper(mb_substr(implode(' ', $parts), 0, 1)).str_repeat('*', max(1, mb_strlen(implode(' ', $parts)) - 1)) : '');
    }

    public static function maskNo(string $no): string
    {
        return preg_replace('/^(.*-)(.{2})(.*)$/', '$1**$3', $no);
    }

    public static function serviceLabel(?string $type): string
    {
        return BillingController::SERVICE_TYPES[$type ?? 'general'] ?? ucfirst($type ?? 'Service');
    }

    public static function labStatusCode(string $status): string
    {
        return self::LAB_STATUS_MAP[$status] ?? 'order_received';
    }

    public static function statusName(string $code): string
    {
        return ServiceStatusDefinition::where('code', $code)->value('name') ?? Str::headline($code);
    }

    public static function isException(string $code): bool
    {
        return (bool) ServiceStatusDefinition::where('code', $code)->value('is_exception');
    }

    public static function statusColor(string $code): string
    {
        return ServiceStatusDefinition::where('code', $code)->value('color') ?? '#64748b';
    }

    // ---------- status events (admin + auto) ----------

    public static function recordEvent($trackable, string $code, ?string $remarks = null, $user = null, ?string $department = null): ServiceStatusEvent
    {
        return ServiceStatusEvent::create([
            'trackable_type' => $trackable->getMorphClass(),
            'trackable_id' => $trackable->id,
            'status_code' => $code,
            'status_name' => self::statusName($code),
            'remarks' => $remarks,
            'changed_by' => $user?->id ?? auth()->id(),
            'department' => $department,
        ]);
    }

    public static function eventsFor($trackable)
    {
        return ServiceStatusEvent::where('trackable_type', $trackable->getMorphClass())
            ->where('trackable_id', $trackable->id)->with('changer:id,name')->latest()->get();
    }

    // ---------- OTP + report tokens ----------

    public static function requestReportOtp(LabOrder $order): bool
    {
        $phone = $order->patient?->phone;
        if (! $phone) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        TrackingOtp::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
        ]);
        SmsService::send($phone, "Your report verification code is {$code}. Valid 10 minutes.", 'report_otp');
        session()->flash('dev_otp', $code);

        return true;
    }

    public static function verifyReportOtp(string $phone, string $code): bool
    {
        $otp = TrackingOtp::where('phone', $phone)->whereNull('consumed_at')->latest()->first();
        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5 || ! Hash::check($code, $otp->code_hash)) {
            $otp?->increment('attempts');

            return false;
        }
        $otp->update(['consumed_at' => now()]);

        return true;
    }

    public static function issueReportToken(LabOrder $order, ?string $ip = null): TrackingToken
    {
        return TrackingToken::create([
            'token' => Str::random(64),
            'patient_id' => $order->patient_id,
            'lab_order_id' => $order->id,
            'expires_at' => now()->addMinutes(30),
            'ip' => $ip,
        ]);
    }
}
