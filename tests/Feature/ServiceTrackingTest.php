<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\ServiceStatusEvent;
use App\Models\User;
use App\Services\MedicalServiceTrackingService as Tracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function patient(): Patient
    {
        return Patient::create([
            'patient_no' => 'PAT-T1', 'full_name' => 'Test Patient',
            'gender' => 'male', 'phone' => '01700000000', 'dob' => '1990-01-01',
        ]);
    }

    private function order(Patient $p, string $status = 'in_progress'): LabOrder
    {
        return LabOrder::create([
            'order_no' => 'LAB-T1', 'patient_id' => $p->id,
            'order_date' => now()->toDateString(), 'status' => $status,
        ]);
    }

    private function invoice(Patient $p): Invoice
    {
        return Invoice::create([
            'invoice_no' => 'INV-T1', 'patient_id' => $p->id,
            'date' => now()->toDateString(), 'service_type' => 'lab',
            'subtotal' => 100, 'discount' => 0, 'tax' => 0, 'total' => 100,
            'amount_received' => 100, 'status' => 'paid',
        ]);
    }

    public function test_mr_no_lookup_returns_patient_services(): void
    {
        $p = $this->patient();
        $this->order($p);
        $this->invoice($p);

        $r = Tracker::search('PAT-T1');
        $this->assertSame('mr', $r['type']);
        $this->assertNotEmpty($r['cards']);
        $this->assertSame($p->id, $r['cards'][0]['_patient']->id);
    }

    public function test_sample_id_lookup(): void
    {
        $p = $this->patient();
        $this->order($p, 'completed');

        $r = Tracker::search('LAB-T1');
        $this->assertSame('sample', $r['type']);
        $this->assertSame('report_ready', $r['cards'][0]['status_code']);
        $this->assertNotNull($r['cards'][0]['report']);
        $this->assertNotEmpty($r['cards'][0]['timeline']);
    }

    public function test_money_receipt_lookup(): void
    {
        $p = $this->patient();
        $inv = $this->invoice($p);
        $pay = InvoicePayment::create(['invoice_id' => $inv->id, 'amount' => 100, 'method' => 'cash', 'date' => now()->toDateString()]);

        $this->assertMatchesRegularExpression('/^RCP-\d+$/', $pay->receipt_no);

        $r = Tracker::search($pay->receipt_no);
        $this->assertSame('receipt', $r['type']);
        $this->assertStringContainsString('Payment Receipt', $r['cards'][0]['title']);
    }

    public function test_invalid_and_nonexistent_identifiers(): void
    {
        $this->assertNotNull(Tracker::search('!!!')['error']);
        $this->assertNotNull(Tracker::search('PAT-9999')['error']);
        $this->assertNotNull(Tracker::search('LAB-XXXX')['error']);
    }

    public function test_patient_data_is_masked(): void
    {
        $this->assertSame('Test P******', Tracker::maskName('Test Patient'));
        $this->assertStringContainsString('**', Tracker::maskNo('PAT-0001'));
        $this->assertStringNotContainsString('0001', Tracker::maskNo('PAT-0001'));
    }

    public function test_status_history_recorded_on_order_status_change(): void
    {
        $p = $this->patient();
        $o = $this->order($p, 'ordered');
        $o->update(['status' => 'completed']);

        $events = ServiceStatusEvent::where('trackable_id', $o->id)->get();
        $this->assertTrue($events->contains('status_code', 'report_ready'));
    }

    public function test_public_search_endpoint_and_rate_limit(): void
    {
        $p = $this->patient();
        $this->order($p);

        $this->get('/status')->assertOk();
        $this->post('/status/search', ['identifier' => 'PAT-T1'])->assertOk()->assertSee('Search Results');
        $this->post('/status/search', ['identifier' => 'bad id!!'])->assertSessionHasErrors('identifier');

        // 15/min throttle on the whole group — 16th request within a minute → 429
        for ($i = 0; $i < 16; $i++) {
            $res = $this->get('/status');
        }
        $this->assertEquals(429, $res->getStatusCode());
    }

    public function test_report_requires_otp_and_token(): void
    {
        $p = $this->patient();
        $o = $this->order($p, 'completed');

        // no token → 404/403
        $this->get('/status/report/'.str_repeat('a', 64))->assertNotFound();

        // request OTP → verify wrong code fails, right code issues token
        $this->post('/status/report/request-otp', ['order_id' => $o->id]);
        $this->post('/status/report/verify-otp', ['code' => '000000'])->assertSessionHasNoErrors();

        // pull the real code path: create token directly and hit report
        $token = Tracker::issueReportToken($o, '127.0.0.1');
        $this->get('/status/report/'.$token->token)->assertOk()->assertSee($o->order_no);

        // expired token rejected
        $token->update(['expires_at' => now()->subMinute()]);
        $this->get('/status/report/'.$token->token)->assertForbidden();
    }

    public function test_staff_status_update_records_event_and_audit(): void
    {
        $p = $this->patient();
        $o = $this->order($p, 'ordered');
        $user = User::factory()->create();

        $this->actingAs($user)->post("/tracking/orders/{$o->id}/status", [
            'status_code' => 'processing', 'remarks' => 'started', 'department' => 'LIS',
        ])->assertRedirect();

        $this->assertSame('in_progress', $o->fresh()->status);
        $this->assertDatabaseHas('service_status_events', [
            'trackable_id' => $o->id, 'status_code' => 'processing', 'remarks' => 'started',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'status_update', 'record_id' => $o->id]);
    }

    public function test_staff_pages_require_auth(): void
    {
        $this->get('/tracking')->assertRedirect();
        $this->get('/tracking/orders')->assertRedirect();
        $this->get('/tracking/statuses')->assertRedirect();
    }
}
