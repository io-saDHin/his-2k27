<?php

namespace Tests\Feature;

use App\Models\OtRoom;
use App\Models\OtSurgery;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtModuleTest extends TestCase
{
    use RefreshDatabase;

    private function patient(): Patient
    {
        return Patient::create([
            'patient_no' => 'PAT-OT1', 'full_name' => 'OT Patient',
            'gender' => 'male', 'phone' => '01700000000', 'dob' => '1990-01-01',
        ]);
    }

    private function surgery(Patient $p, array $overrides = []): OtSurgery
    {
        return OtSurgery::create(array_merge([
            'surgery_no' => 'SUR-T1', 'patient_id' => $p->id,
            'scheduled_at' => now()->addDay(), 'duration_mins' => 60,
            'type' => 'elective', 'status' => 'scheduled',
        ], $overrides));
    }

    public function test_booking_creates_surgery_with_checklist(): void
    {
        $p = $this->patient();
        $room = OtRoom::create(['name' => 'OT-1', 'type' => 'general']);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/ot/surgeries', [
            'patient_id' => $p->id,
            'ot_room_id' => $room->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'duration_mins' => 90,
            'procedure' => 'Appendectomy',
        ])->assertRedirect();

        $surgery = OtSurgery::where('patient_id', $p->id)->firstOrFail();
        $this->assertSame('SUR-0001', $surgery->surgery_no);
        $this->assertSame('scheduled', $surgery->status);
        $this->assertGreaterThanOrEqual(10, $surgery->checklistItems()->count());
    }

    public function test_status_transitions_and_completion_timestamp(): void
    {
        $p = $this->patient();
        $s = $this->surgery($p);
        $user = User::factory()->create();

        $this->actingAs($user)->post("/ot/surgeries/{$s->id}/status", ['status' => 'completed'])
            ->assertStatus(422);

        $this->actingAs($user)->post("/ot/surgeries/{$s->id}/status", ['status' => 'in_ot'])->assertRedirect();
        $this->assertNotNull($s->fresh()->actual_start);

        $this->actingAs($user)->post("/ot/surgeries/{$s->id}/status", ['status' => 'completed', 'notes' => 'Stable'])->assertRedirect();
        $fresh = $s->fresh();
        $this->assertSame('completed', $fresh->status);
        $this->assertNotNull($fresh->actual_end);
        $this->assertStringContainsString('Stable', $fresh->post_op_notes);
    }

    public function test_checklist_toggle_and_anesthesia_vital_records(): void
    {
        $p = $this->patient();
        $s = $this->surgery($p);
        $user = User::factory()->create();

        $item = $s->checklistItems()->create(['category' => 'pre_op', 'label' => 'Custom check', 'sort_order' => 99]);
        $this->actingAs($user)->post("/ot/checklist/{$item->id}/toggle")->assertRedirect();
        $this->assertTrue($item->fresh()->is_done);
        $this->assertSame($user->id, $item->fresh()->done_by);

        $this->actingAs($user)->post("/ot/surgeries/{$s->id}/anesthesia", [
            'phase' => 'maintenance', 'hr' => 72, 'spo2' => 99, 'agent' => 'Sevoflurane',
        ])->assertRedirect();
        $this->assertDatabaseHas('ot_anesthesia_records', ['ot_surgery_id' => $s->id, 'hr' => 72]);

        $this->actingAs($user)->post("/ot/surgeries/{$s->id}/vitals", [
            'sbp' => 120, 'dbp' => 80, 'temperature' => 36.5,
        ])->assertRedirect();
        $this->assertDatabaseHas('ot_vitals', ['ot_surgery_id' => $s->id, 'sbp' => 120]);
    }

    public function test_ot_pages_render_for_staff(): void
    {
        $p = $this->patient();
        $s = $this->surgery($p);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/ot')->assertOk();
        $this->actingAs($user)->get('/ot/schedule')->assertOk();
        $this->actingAs($user)->get("/ot/surgeries/{$s->id}")->assertOk();
        $this->actingAs($user)->get('/ot/report')->assertOk();
    }

    public function test_ot_pages_require_auth(): void
    {
        $this->get('/ot')->assertRedirect();
        $this->get('/ot/schedule')->assertRedirect();
        $this->get('/ot/report')->assertRedirect();
    }
}
