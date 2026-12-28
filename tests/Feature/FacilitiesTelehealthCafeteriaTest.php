<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\CafeteriaItem;
use App\Models\CafeteriaOrder;
use App\Models\Doctor;
use App\Models\MaintenanceSchedule;
use App\Models\Patient;
use App\Models\SanitationLog;
use App\Models\TelehealthSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilitiesTelehealthCafeteriaTest extends TestCase
{
    use RefreshDatabase;

    private function patient(): Patient
    {
        return Patient::create([
            'patient_no' => 'PAT-M1', 'full_name' => 'Module Patient',
            'gender' => 'female', 'phone' => '01700000001', 'dob' => '1992-05-05',
        ]);
    }

    // ---------- Telehealth ----------

    public function test_telehealth_booking_and_status_flow(): void
    {
        $p = $this->patient();
        $doctor = Doctor::create(['name' => 'Dr. Test', 'status' => 'active']);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/telehealth/sessions', [
            'patient_id' => $p->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
            'type' => 'video',
            'reason' => 'Follow-up',
        ])->assertRedirect();

        $session = TelehealthSession::firstOrFail();
        $this->assertSame('THL-0001', $session->session_no);
        $this->assertSame('scheduled', $session->status);

        $this->actingAs($user)->post("/telehealth/sessions/{$session->id}/status", ['status' => 'completed'])
            ->assertStatus(422);

        $this->actingAs($user)->post("/telehealth/sessions/{$session->id}/status", ['status' => 'in_progress'])->assertRedirect();
        $this->assertNotNull($session->fresh()->started_at);

        $this->actingAs($user)->post("/telehealth/sessions/{$session->id}/status", ['status' => 'completed'])->assertRedirect();
        $fresh = $session->fresh();
        $this->assertSame('completed', $fresh->status);
        $this->assertNotNull($fresh->ended_at);
    }

    // ---------- Cafeteria ----------

    public function test_pos_order_creates_lines_and_decrements_stock(): void
    {
        $item = CafeteriaItem::create([
            'name' => 'Chicken Biriyani', 'category' => 'food',
            'price' => 120, 'available' => true, 'stock_qty' => 10, 'low_stock_threshold' => 3,
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/cafeteria/orders', [
            'customer_name' => 'Dr. Staff',
            'customer_type' => 'staff',
            'dietary_notes' => 'no spice',
            'items' => [$item->id => 3],
        ])->assertRedirect();

        $order = CafeteriaOrder::firstOrFail();
        $this->assertSame('CAF-0001', $order->order_no);
        $this->assertEquals(360, $order->total);
        $this->assertSame('staff', $order->customer_type);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(7, $item->fresh()->stock_qty);
    }

    public function test_pos_rejects_insufficient_stock(): void
    {
        $item = CafeteriaItem::create([
            'name' => 'Tea', 'category' => 'beverage', 'price' => 10,
            'available' => true, 'stock_qty' => 2,
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/cafeteria/orders', [
            'customer_name' => 'Walk-in',
            'items' => [$item->id => 5],
        ])->assertStatus(422);

        $this->assertSame(0, CafeteriaOrder::count());
        $this->assertSame(2, $item->fresh()->stock_qty);
    }

    public function test_order_status_flow(): void
    {
        $order = CafeteriaOrder::create([
            'order_no' => 'CAF-T1', 'customer_name' => 'Test', 'order_date' => today()->toDateString(),
            'status' => 'pending', 'total' => 50,
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->post("/cafeteria/orders/{$order->id}/status", ['status' => 'served'])->assertRedirect();
        $this->assertSame('served', $order->fresh()->status);
    }

    // ---------- Facilities ----------

    public function test_maintenance_schedule_completion_rolls_next_due(): void
    {
        $asset = Asset::create(['asset_no' => 'AST-T1', 'name' => 'ECG Machine', 'status' => 'available']);
        $schedule = MaintenanceSchedule::create([
            'asset_id' => $asset->id, 'title' => 'Calibration', 'type' => 'calibration',
            'frequency_days' => 90, 'status' => 'active',
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->post("/facilities/schedules/{$schedule->id}/complete")->assertRedirect();
        $fresh = $schedule->fresh();
        $this->assertSame('active', $fresh->status);
        $this->assertSame(today()->addDays(90)->toDateString(), $fresh->next_due->toDateString());
    }

    public function test_sanitation_status_marks_done(): void
    {
        $log = SanitationLog::create([
            'area' => 'OT-1', 'task_type' => 'disinfection',
            'scheduled_date' => today()->toDateString(), 'status' => 'scheduled',
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->post("/facilities/sanitation/{$log->id}", ['status' => 'done'])->assertRedirect();
        $fresh = $log->fresh();
        $this->assertSame('done', $fresh->status);
        $this->assertNotNull($fresh->done_at);
    }

    public function test_work_order_creates_office_ticket(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/facilities/tickets', [
            'title' => 'AC not cooling', 'department' => 'Maintenance', 'priority' => 'high',
        ])->assertRedirect();

        $this->assertDatabaseHas('office_tickets', [
            'title' => 'AC not cooling', 'department' => 'Maintenance', 'status' => 'open',
        ]);
    }

    public function test_module_pages_render_and_require_auth(): void
    {
        $user = User::factory()->create();
        $p = $this->patient();
        $session = TelehealthSession::create([
            'session_no' => 'THL-T1', 'patient_id' => $p->id,
            'scheduled_at' => now()->addDay(), 'status' => 'scheduled',
        ]);

        $this->actingAs($user)->get('/telehealth')->assertOk();
        $this->actingAs($user)->get('/telehealth/schedule')->assertOk();
        $this->actingAs($user)->get("/telehealth/sessions/{$session->id}")->assertOk();
        $this->actingAs($user)->get('/cafeteria')->assertOk();
        $this->actingAs($user)->get('/cafeteria/pos')->assertOk();
        $this->actingAs($user)->get('/facilities')->assertOk();
    }

    public function test_module_pages_require_auth(): void
    {
        $this->get('/telehealth')->assertRedirect();
        $this->get('/cafeteria')->assertRedirect();
        $this->get('/facilities')->assertRedirect();
    }
}
