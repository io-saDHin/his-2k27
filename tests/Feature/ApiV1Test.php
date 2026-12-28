<?php

namespace Tests\Feature;

use App\Models\AnalyzerResult;
use App\Models\Bed;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\LabMachine;
use App\Models\LabOrder;
use App\Models\Medicine;
use App\Models\OpdToken;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Models\Visit;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::create(['name' => 'Super Admin', 'is_system' => true]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function token(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    private function patient(): Patient
    {
        return Patient::create([
            'patient_no' => 'PAT-API1', 'full_name' => 'API Patient',
            'gender' => 'male', 'phone' => '01700000099', 'dob' => '1990-01-01',
        ]);
    }

    public function test_login_returns_token_and_me_works(): void
    {
        $user = $this->admin();

        $res = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $res->assertOk()->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'email', 'role']]);

        $this->withToken($res->json('token'))->getJson('/api/v1/auth/me')
            ->assertOk()->assertJsonPath('email', $user->email);
    }

    public function test_login_rejects_bad_credentials(): void
    {
        $user = $this->admin();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong',
        ])->assertStatus(401);
    }

    public function test_protected_routes_require_token(): void
    {
        $this->getJson('/api/v1/patients')->assertStatus(401);
        $this->getJson('/api/v1/queue')->assertStatus(401);
    }

    public function test_patients_index_and_show(): void
    {
        $user = $this->admin();
        $p = $this->patient();

        $this->withToken($this->token($user))->getJson('/api/v1/patients')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.patient_no', 'PAT-API1');

        $this->withToken($this->token($user))->getJson("/api/v1/patients/{$p->id}")
            ->assertOk()->assertJsonPath('patient.full_name', 'API Patient')
            ->assertJsonStructure(['recent_visits', 'recent_invoices']);
    }

    public function test_queue_lists_today_and_updates_status(): void
    {
        $user = $this->admin();
        $p = $this->patient();
        $doctor = Doctor::create(['name' => 'Dr. API', 'status' => 'active']);
        $token = OpdToken::create([
            'patient_id' => $p->id, 'doctor_id' => $doctor->id,
            'date' => today()->toDateString(), 'token_no' => 'ER-0001',
            'status' => 'waiting', 'emergency' => true,
        ]);

        $this->withToken($this->token($user))->getJson('/api/v1/queue')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.token_no', 'ER-0001')
            ->assertJsonPath('data.0.emergency', true);

        $this->withToken($this->token($user))
            ->patchJson("/api/v1/queue/{$token->id}/status", ['status' => 'called'])
            ->assertOk()->assertJsonPath('data.status', 'called');

        $this->assertSame('called', $token->fresh()->status);
    }

    public function test_visit_vitals_update_and_queue_status(): void
    {
        $user = $this->admin();
        $p = $this->patient();
        $doctor = Doctor::create(['name' => 'Dr. API', 'status' => 'active']);
        $visit = Visit::create([
            'patient_id' => $p->id, 'doctor_id' => $doctor->id,
            'visit_date' => today(), 'queue_status' => 'in_consultation',
        ]);

        $this->withToken($this->token($user))
            ->patchJson("/api/v1/visits/{$visit->id}/vitals", [
                'queue_status' => 'done',
                'vitals' => ['bp_s' => 120, 'bp_d' => 80, 'pulse' => 72, 'spo2' => 98, 'weight' => 70, 'height' => 175],
            ])
            ->assertOk()
            ->assertJsonPath('data.queue_status', 'done')
            ->assertJsonPath('data.vitals.bp_s', 120);

        $fresh = $visit->fresh();
        $this->assertSame('done', $fresh->queue_status);
        $this->assertEquals(22.9, $fresh->vitals['bmi']);
    }

    public function test_visit_show_includes_prescriptions(): void
    {
        $user = $this->admin();
        $p = $this->patient();
        $doctor = Doctor::create(['name' => 'Dr. API', 'status' => 'active']);
        $visit = Visit::create([
            'patient_id' => $p->id, 'doctor_id' => $doctor->id,
            'visit_date' => today(), 'queue_status' => 'done',
        ]);
        $visit->prescriptionItems()->create([
            'name' => 'Paracetamol', 'dose' => '500mg', 'frequency' => 'TDS', 'qty' => 10,
        ]);

        $this->withToken($this->token($user))->getJson("/api/v1/visits/{$visit->id}")
            ->assertOk()
            ->assertJsonPath('data.prescriptions.0.name', 'Paracetamol')
            ->assertJsonStructure(['data' => ['patient', 'doctor', 'lab_orders']]);
    }

    public function test_pharmacy_and_lab_endpoints(): void
    {
        $user = $this->admin();
        $p = $this->patient();
        $doctor = Doctor::create(['name' => 'Dr. API', 'status' => 'active']);

        Medicine::create([
            'name' => 'Amoxicillin', 'generic_name' => 'Amoxicillin',
            'category' => 'Antibiotic', 'unit' => 'strip', 'price' => 25,
            'reorder_level' => 5, 'status' => 'active',
        ]);

        LabOrder::create([
            'order_no' => 'LO-API-1', 'patient_id' => $p->id, 'doctor_id' => $doctor->id,
            'order_date' => today()->toDateString(), 'status' => 'ordered',
        ]);

        $t = $this->token($user);

        $this->withToken($t)->getJson('/api/v1/pharmacy/medicines')
            ->assertOk()->assertJsonPath('data.0.name', 'Amoxicillin');

        $this->withToken($t)->getJson('/api/v1/lab/orders')
            ->assertOk()->assertJsonPath('data.0.order_no', 'LO-API-1');
    }

    public function test_ipd_bed_board_and_admission_flow(): void
    {
        $user = $this->admin();
        $p = $this->patient();
        $ward = Ward::create(['name' => 'General Ward', 'type' => 'general', 'capacity' => 2, 'charge_per_day' => 500]);
        $bed = Bed::create(['ward_id' => $ward->id, 'bed_no' => 'G-01', 'status' => 'available']);

        // admit via API
        $res = $this->withToken($this->token($user))->postJson('/api/v1/ipd/admissions', [
            'patient_id' => $p->id,
            'ward_id' => $ward->id,
            'bed_id' => $bed->id,
            'reason' => 'Fever',
        ]);
        $res->assertCreated()->assertJsonPath('data.status', 'admitted');
        $this->assertSame('occupied', $bed->fresh()->status);

        // bed board shows occupant
        $board = $this->withToken($this->token($user))->getJson('/api/v1/ipd/beds')->assertOk();
        $this->assertSame(1, $board->json('stats.occupied'));
        $this->assertSame('API Patient', $board->json('wards.0.beds.0.patient.full_name'));

        // double-booking rejected
        $p2 = Patient::create(['patient_no' => 'PAT-API2', 'full_name' => 'Second', 'gender' => 'female', 'dob' => '1995-01-01']);
        $this->withToken($this->token($user))->postJson('/api/v1/ipd/admissions', [
            'patient_id' => $p2->id, 'bed_id' => $bed->id,
        ])->assertStatus(422);

        // discharge frees the bed
        $admissionId = $res->json('data.id');
        $this->withToken($this->token($user))
            ->patchJson("/api/v1/ipd/admissions/{$admissionId}/discharge")
            ->assertOk()->assertJsonPath('data.status', 'discharged');
        $this->assertSame('available', $bed->fresh()->status);
    }

    public function test_billing_invoices_and_dues(): void
    {
        $user = $this->admin();
        $p = $this->patient();
        Invoice::create([
            'invoice_no' => 'INV-API-1', 'patient_id' => $p->id,
            'date' => today()->toDateString(), 'subtotal' => 100, 'total' => 100,
            'amount_received' => 40, 'status' => 'partial', 'service_type' => 'opd',
        ]);

        $t = $this->token($user);
        $this->withToken($t)->getJson('/api/v1/billing/invoices')
            ->assertOk()->assertJsonPath('data.0.invoice_no', 'INV-API-1')
            ->assertJsonPath('data.0.balance', 60);

        $this->withToken($t)->getJson('/api/v1/billing/invoices/dues')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_analyzer_results_feed(): void
    {
        $user = $this->admin();
        $machine = LabMachine::create([
            'name' => 'Mindray BS-240', 'model' => 'BS-240', 'department' => 'biochemistry',
            'protocol' => 'hl7', 'status' => 'online', 'enabled' => true,
        ]);
        AnalyzerResult::create([
            'machine_id' => $machine->id, 'lab_id' => 'S-100', 'patient_name' => 'API Patient',
            'parameter' => 'Hemoglobin', 'result_value' => '9.1', 'unit' => 'g/dL',
            'reference_range' => '12-16', 'flag' => 'low', 'received_at' => now()->toDateTimeString(),
        ]);

        $this->withToken($this->token($user))->getJson('/api/v1/lab/analyzer-results?abnormal=1')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.parameter', 'Hemoglobin')
            ->assertJsonPath('data.0.machine.name', 'Mindray BS-240');
    }

    public function test_user_without_permission_gets_403(): void
    {
        $role = Role::create(['name' => 'Viewer', 'is_system' => false, 'permissions' => ['patients' => ['view']]]);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->withToken($this->token($user))->getJson('/api/v1/patients')->assertOk();
        $this->withToken($this->token($user))->getJson('/api/v1/queue')->assertForbidden();
    }
}
