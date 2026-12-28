<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_landing_page_at_root(): void
    {
        $this->get('/')->assertOk()->assertSee('Book Appointment');
    }

    public function test_staff_still_get_dashboard_at_root(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk()->assertSee('Command Center');
    }

    public function test_public_can_book_appointment_and_creates_patient(): void
    {
        $dept = Department::create(['name' => 'Cardiology', 'code' => 'CARD']);
        $doctor = Doctor::create([
            'name' => 'Karim Rahman', 'department_id' => $dept->id,
            'specialization' => 'Cardiologist', 'consultation_fee' => 800, 'status' => 'active',
        ]);

        $this->post('/welcome/book', [
            'full_name' => 'Nadia Islam',
            'phone' => '01712345678',
            'gender' => 'female',
            'doctor_id' => $doctor->id,
            'appointment_date' => today()->addDay()->toDateString(),
            'time' => '11:00',
            'type' => 'consultation',
        ])->assertRedirect(route('landing.home'));

        $patient = Patient::where('phone', '01712345678')->firstOrFail();
        $this->assertSame('Nadia Islam', $patient->full_name);
        $this->assertSame('PAT-0001', $patient->patient_no);

        $appt = Appointment::where('patient_id', $patient->id)->where('doctor_id', $doctor->id)->firstOrFail();
        $this->assertSame('scheduled', $appt->status);
        $this->assertSame($dept->id, $appt->department_id);
        $this->assertStringContainsString('Booked via Website', $appt->notes);
    }

    public function test_booking_reuses_existing_patient_by_phone(): void
    {
        $doctor = Doctor::create(['name' => 'Ayesha Khan', 'status' => 'active']);
        $existing = Patient::create([
            'patient_no' => 'PAT-0099', 'full_name' => 'Old Name',
            'gender' => 'male', 'dob' => '1990-01-01', 'phone' => '01811111111', 'status' => 'active',
        ]);

        $this->post('/welcome/book', [
            'full_name' => 'Different Name', 'phone' => '01811111111', 'gender' => 'male',
            'doctor_id' => $doctor->id,
            'appointment_date' => today()->addDays(2)->toDateString(),
            'type' => 'follow_up',
        ])->assertRedirect();

        $this->assertSame(1, Patient::where('phone', '01811111111')->count());
        $this->assertSame('PAT-0099', $existing->fresh()->patient_no);
        $this->assertSame(1, Appointment::where('patient_id', $existing->id)->count());
    }

    public function test_booking_validates_required_fields(): void
    {
        $this->post('/welcome/book', [])->assertSessionHasErrors(['full_name', 'phone', 'gender', 'doctor_id', 'appointment_date', 'type']);
    }
}
