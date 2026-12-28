<?php

namespace Database\Seeders;

use App\Models\AccountHead;
use App\Models\Admission;
use App\Models\Ambulance;
use App\Models\AmbulanceTrip;
use App\Models\AnalyzerResult;
use App\Models\Appointment;
use App\Models\Attendance;
use App\Models\Bed;
use App\Models\BirthCertificate;
use App\Models\BloodDonor;
use App\Models\BloodRequisition;
use App\Models\BloodUnit;
use App\Models\CafeteriaItem;
use App\Models\CafeteriaOrder;
use App\Models\CafeteriaOrderItem;
use App\Models\DeathCertificate;
use App\Models\Department;
use App\Models\Designation;
use App\Models\DischargeSummary;
use App\Models\Doctor;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\EmployeeShift;
use App\Models\FamilyMember;
use App\Models\Holiday;
use App\Models\HrDepartment;
use App\Models\IntegrationLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\LabMachine;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\LabResult;
use App\Models\LabTest;
use App\Models\LaundryOrder;
use App\Models\LeaveRequest;
use App\Models\MedicalCertificate;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\OpdToken;
use App\Models\OtRoom;
use App\Models\OtSurgery;
use App\Models\Patient;
use App\Models\Payroll;
use App\Models\PharmacySale;
use App\Models\PharmacySaleItem;
use App\Models\PrescriptionItem;
use App\Models\PrescriptionTemplate;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RadiologyReport;
use App\Models\SalaryStructure;
use App\Models\Shift;
use App\Models\SmsLog;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Visit;
use App\Models\Voucher;
use App\Models\VoucherEntry;
use App\Models\Ward;
use App\Models\ZkDevice;
use App\Models\ZkSyncLog;
use App\Support\AttendanceProcessor;
use App\Support\ZkClient;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@hospital.local',
            'password' => Hash::make('password'),
        ]);

        $depts = collect([
            ['General Medicine', 'GM', 'Dr. House'],
            ['Pediatrics', 'PED', 'Dr. Children'],
            ['Surgery', 'SUR', 'Dr. Blade'],
            ['Maternity', 'MAT', 'Dr. Midwife'],
            ['Emergency', 'ER', 'Dr. Trauma'],
            ['Radiology', 'RAD', null],
        ])->map(fn ($d) => Department::create(['name' => $d[0], 'code' => $d[1], 'head' => $d[2]]));

        $doctors = collect([
            ['Dr. Sarah Connor', 0, 'General Physician', '08030001111', 5000],
            ['Dr. James Wong', 1, 'Pediatrician', '08030002222', 6000],
            ['Dr. Amara Osei', 2, 'Surgeon', '08030003333', 15000],
            ['Dr. Lena Fischer', 3, 'Obstetrician', '08030004444', 12000],
            ['Dr. Raj Patel', 4, 'Emergency Specialist', '08030005555', 8000],
            ['Dr. Kim Lee', 5, 'Radiologist', '08030006666', 10000],
        ])->map(fn ($d) => Doctor::create([
            'name' => $d[0], 'department_id' => $depts[$d[1]]->id,
            'specialization' => $d[2], 'phone' => $d[3], 'email' => strtolower(str_replace(' ', '.', $d[0])).'@hospital.local',
            'license_no' => 'LIC-'.rand(10000, 99999), 'consultation_fee' => $d[4], 'status' => 'active',
        ]));

        $patients = collect([
            ['John Doe', 'male', '1985-04-12', 'O+', '08011112222', 'john@example.com', '12 Main St', '08099990001'],
            ['Jane Smith', 'female', '1990-09-23', 'A+', '08033334444', 'jane@example.com', '45 Oak Ave', '08099990002'],
            ['Baby Anna', 'female', '2026-01-02', null, '08055556666', null, '7 Pine Rd', '08099990003'],
            ['Robert Brown', 'male', '1972-12-01', 'B-', '08077778888', 'bob@example.com', '9 Elm St', '08099990004'],
            ['Maria Garcia', 'female', '1988-06-15', 'AB+', '08022223333', 'maria@example.com', '3 Cedar Ln', '08099990005'],
            ['Ahmed Hassan', 'male', '1960-03-30', 'O-', '08044445555', 'ahmed@example.com', '21 Birch Way', '08099990006'],
        ])->map(fn ($p, $i) => Patient::create([
            'patient_no' => 'PAT-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT),
            'full_name' => $p[0], 'gender' => $p[1], 'dob' => $p[2], 'blood_group' => $p[3],
            'phone' => $p[4], 'email' => $p[5], 'address' => $p[6], 'emergency_contact' => $p[7],
            'status' => 'active',
        ]));

        $wards = collect([
            ['General Ward A', 'general', 20, 5000],
            ['ICU', 'icu', 8, 25000],
            ['Private Suite', 'private', 5, 40000],
            ['Maternity Ward', 'maternity', 10, 15000],
        ])->map(fn ($w) => Ward::create(['name' => $w[0], 'type' => $w[1], 'capacity' => $w[2], 'charge_per_day' => $w[3]]));

        $wards->each(function ($w, $wi) {
            for ($i = 1; $i <= min(3, $w->capacity); $i++) {
                Bed::create(['ward_id' => $w->id, 'bed_no' => $w->name.'-'.$i, 'status' => 'available']);
            }
        });

        foreach ($patients->take(4) as $i => $p) {
            Appointment::create([
                'patient_id' => $p->id, 'doctor_id' => $doctors[$i % 6]->id,
                'department_id' => $depts[$i % 6]->id,
                'appointment_date' => today()->addDays($i - 1), 'time' => ['09:00', '10:30', '14:00', '16:30'][$i % 4],
                'type' => ['consultation', 'follow_up', 'checkup'][$i % 3],
                'status' => ['scheduled', 'completed', 'scheduled'][$i % 3],
            ]);

            Visit::create([
                'patient_id' => $p->id, 'doctor_id' => $doctors[$i % 6]->id,
                'visit_date' => today()->subDays($i + 1),
                'symptoms' => 'Fever and cough', 'diagnosis' => 'Viral infection',
                'prescription' => 'Paracetamol 500mg TDS x 5 days', 'fee' => 5000,
            ]);
        }

        $admission = Admission::create([
            'patient_id' => $patients[0]->id, 'doctor_id' => $doctors[0]->id,
            'ward_id' => $wards[0]->id, 'admission_date' => today()->subDays(3),
            'reason' => 'Observation after fall', 'status' => 'admitted',
        ]);
        Bed::where('id', Bed::where('ward_id', $wards[0]->id)->value('id'))->update(['status' => 'occupied']);

        $invoice = Invoice::create([
            'invoice_no' => 'INV-0001', 'patient_id' => $patients[0]->id, 'admission_id' => $admission->id,
            'date' => today(), 'subtotal' => 30000, 'tax' => 0, 'total' => 30000, 'status' => 'unpaid',
        ]);
        InvoiceItem::create(['invoice_id' => $invoice->id, 'description' => 'Ward charges (3 days)', 'quantity' => 3, 'unit_price' => 5000, 'amount' => 15000]);
        InvoiceItem::create(['invoice_id' => $invoice->id, 'description' => 'Consultation fee', 'quantity' => 1, 'unit_price' => 5000, 'amount' => 5000]);
        InvoiceItem::create(['invoice_id' => $invoice->id, 'description' => 'Lab panel', 'quantity' => 1, 'unit_price' => 10000, 'amount' => 10000]);

        // LIS
        $tests = collect([
            ['Complete Blood Count', 'CBC', 'hematology', 5000, 4],
            ['Blood Glucose (Fasting)', 'GLU', 'biochemistry', 3000, 2],
            ['Lipid Profile', 'LIP', 'biochemistry', 8000, 24],
            ['Urinalysis', 'URI', 'pathology', 4000, 6],
            ['Malaria RDT', 'MAL', 'microbiology', 3500, 1],
            ['Thyroid Panel (TSH)', 'TSH', 'immunology', 12000, 48],
        ])->map(fn ($t) => LabTest::create(['name' => $t[0], 'code' => $t[1], 'category' => $t[2], 'price' => $t[3], 'turnaround_hours' => $t[4]]));

        $order = LabOrder::create([
            'order_no' => 'LAB-0001', 'patient_id' => $patients[0]->id, 'doctor_id' => $doctors[0]->id,
            'order_date' => today(), 'status' => 'in_progress',
        ]);
        $order->items ?? null;
        foreach ($tests->take(3) as $t) {
            LabOrderItem::create(['lab_order_id' => $order->id, 'lab_test_id' => $t->id, 'price' => $t->price]);
        }
        LabResult::create(['lab_order_id' => $order->id, 'lab_test_id' => $tests[0]->id, 'result_value' => 'WBC 7.2, RBC 4.8, Hgb 14.1', 'unit' => '', 'normal_range' => 'WBC 4-11', 'status' => 'completed', 'tested_by' => 'Lab Tech Amina', 'tested_at' => today(), 'remarks' => 'Within normal limits']);
        LabResult::create(['lab_order_id' => $order->id, 'lab_test_id' => $tests[1]->id, 'status' => 'pending']);

        // HRM
        $hrDepts = collect([['Nursing', 'Sister Mary'], ['Administration', 'Mr. Clerk'], ['Laboratory', 'Dr. Lab'], ['Support Services', 'Ms. Ops']])
            ->map(fn ($d) => HrDepartment::create(['name' => $d[0], 'head' => $d[1]]));

        $empData = [
            ['Nurse Aisha Bello', 0, 'Registered Nurse', '2020-03-15', 350000],
            ['Nurse Tunde Ade', 0, 'Staff Nurse', '2021-07-01', 280000],
            ['Admin Clerk Funke', 1, 'Records Officer', '2019-01-10', 250000],
            ['Lab Tech Amina Yusuf', 2, 'Medical Lab Scientist', '2022-05-20', 320000],
            ['Driver Musa Danladi', 3, 'Ambulance Driver', '2023-02-01', 200000],
            ['Cleaner Grace Okafor', 3, 'Housekeeper', '2023-09-12', 120000],
        ];
        $employees = collect($empData)->map(fn ($e, $i) => Employee::create([
            'employee_no' => 'EMP-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT),
            'name' => $e[0], 'hr_department_id' => $hrDepts[$e[1]]->id, 'position' => $e[2],
            'joining_date' => $e[3], 'phone' => '080'.rand(10000000, 99999999),
            'email' => 'emp'.$i.'@hospital.local', 'basic_salary' => $e[4], 'status' => 'active',
        ]));

        foreach ($employees as $e) {
            Attendance::create(['employee_id' => $e->id, 'date' => today(), 'check_in' => '08:00', 'check_out' => null, 'status' => 'present']);
            Attendance::create(['employee_id' => $e->id, 'date' => today()->subDay(), 'check_in' => '07:55', 'check_out' => '16:30', 'status' => 'present']);
            LeaveRequest::create(['employee_id' => $e->id, 'type' => 'casual', 'from_date' => today()->addDays(5), 'to_date' => today()->addDays(6), 'reason' => 'Family event', 'status' => $e->id % 2 ? 'pending' : 'approved']);
            Payroll::create(['employee_id' => $e->id, 'month' => now()->month, 'year' => now()->year, 'basic_salary' => $e->basic_salary, 'allowances' => 50000, 'deductions' => 30000, 'net_salary' => $e->basic_salary + 20000, 'status' => 'pending']);
        }

        // Cafeteria
        $menu = collect([
            ['Jollof Rice & Chicken', 'food', 3500], ['Vegetable Soup', 'food', 2000], ['Boiled Yam & Egg Sauce', 'food', 2500],
            ['Fresh Orange Juice', 'beverage', 1500], ['Bottled Water', 'beverage', 500], ['Chapati', 'food', 1000],
            ['Meat Pie', 'snack', 800], ['Zobo Drink', 'beverage', 700], ['Moi Moi', 'food', 1200],
        ])->map(fn ($i) => CafeteriaItem::create(['name' => $i[0], 'category' => $i[1], 'price' => $i[2], 'available' => true]));

        $cafeOrder = CafeteriaOrder::create([
            'order_no' => 'CAF-0001', 'customer_name' => 'Jane Smith', 'patient_id' => $patients[1]->id,
            'order_date' => today(), 'status' => 'preparing', 'total' => 6000,
        ]);
        CafeteriaOrderItem::create(['cafeteria_order_id' => $cafeOrder->id, 'cafeteria_item_id' => $menu[0]->id, 'quantity' => 1, 'unit_price' => 3500]);
        CafeteriaOrderItem::create(['cafeteria_order_id' => $cafeOrder->id, 'cafeteria_item_id' => $menu[4]->id, 'quantity' => 5, 'unit_price' => 500]);

        // Laundry
        LaundryOrder::create(['order_no' => 'LND-0001', 'customer_name' => 'Maternity Ward', 'type' => 'linen', 'items_description' => '20 bed sheets, 20 pillowcases', 'weight_kg' => 12, 'price_per_kg' => 1500, 'total' => 18000, 'order_date' => today(), 'expected_date' => today()->addDay(), 'status' => 'washing']);
        LaundryOrder::create(['order_no' => 'LND-0002', 'customer_name' => 'Nurse Aisha Bello', 'type' => 'uniform', 'items_description' => '2 scrubs sets', 'weight_kg' => 1.5, 'price_per_kg' => 2000, 'total' => 3000, 'order_date' => today(), 'expected_date' => today()->addDay(), 'status' => 'received']);

        // Ambulance
        $amb = Ambulance::create(['ambulance_no' => 'AMB-001', 'driver_name' => 'Musa Danladi', 'phone' => '08055554444', 'status' => 'available']);
        Ambulance::create(['ambulance_no' => 'AMB-002', 'driver_name' => 'Ibrahim Sani', 'phone' => '08066665555', 'status' => 'available']);
        AmbulanceTrip::create(['trip_no' => 'TRP-0001', 'ambulance_id' => $amb->id, 'patient_name' => 'John Doe', 'from_location' => 'General Ward A', 'to_location' => 'City General Hospital', 'purpose' => 'transfer', 'fare' => 15000, 'trip_date' => today(), 'status' => 'completed']);
        AmbulanceTrip::create(['trip_no' => 'TRP-0002', 'ambulance_id' => $amb->id, 'patient_name' => 'Unknown', 'from_location' => 'Highway Bridge', 'to_location' => 'Emergency Dept', 'purpose' => 'emergency', 'fare' => 0, 'trip_date' => today(), 'status' => 'scheduled']);

        // Certificates
        BirthCertificate::create(['certificate_no' => 'BRC-0001', 'baby_name' => 'Baby Anna', 'gender' => 'female', 'date_of_birth' => '2026-01-02', 'time_of_birth' => '03:45', 'place_of_birth' => 'Maternity Ward', 'weight_kg' => 3.2, 'mother_name' => 'Jane Smith', 'mother_age' => 35, 'father_name' => 'John Doe', 'father_age' => 40, 'address' => '45 Oak Ave', 'registrar' => 'Dr. Lena Fischer', 'issues_date' => today(), 'status' => 'issued']);
        DeathCertificate::create(['certificate_no' => 'DEC-0001', 'deceased_name' => 'Elder Thomas', 'gender' => 'male', 'date_of_birth' => '1940-05-10', 'date_of_death' => today()->subDay(), 'time_of_death' => '22:10', 'place_of_death' => 'ICU', 'cause_of_death' => 'Cardiac arrest', 'informant_name' => 'Mary Thomas', 'informant_relation' => 'Daughter', 'address' => '11 Church St', 'registrar' => 'Dr. Sarah Connor', 'issues_date' => today(), 'status' => 'issued']);

        // ============ EXTENDED MODULES ============

        // Patient profile extras + family
        $patients[0]->update(['religion' => 'Christian', 'profession' => 'Teacher', 'contact_name' => 'Jane Smith', 'contact_number' => '08033334444', 'family_no' => 'FAM-001', 'house_no' => 'H-12']);
        $patients[1]->update(['religion' => 'Muslim', 'profession' => 'Nurse', 'contact_name' => 'John Doe', 'contact_number' => '08011112222', 'family_no' => 'FAM-001', 'house_no' => 'H-12']);
        FamilyMember::create(['patient_id' => $patients[0]->id, 'name' => 'Baby Anna', 'age' => 0, 'sex' => 'female', 'relation' => 'Daughter', 'occupation' => 'Student']);
        FamilyMember::create(['patient_id' => $patients[0]->id, 'name' => 'Jane Smith', 'age' => 35, 'sex' => 'female', 'relation' => 'Spouse', 'occupation' => 'Homemaker']);

        // OPD tokens for today
        foreach ($patients->take(4) as $i => $p) {
            OpdToken::create(['patient_id' => $p->id, 'doctor_id' => $doctors[$i % 6]->id, 'department_id' => $depts[$i % 6]->id, 'date' => today(), 'token_no' => 'TOK-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT), 'status' => ['waiting', 'called', 'with_doctor', 'done'][$i % 4]]);
        }

        // Radiology
        RadiologyReport::create(['report_no' => 'RAD-0001', 'patient_id' => $patients[3]->id, 'doctor_id' => $doctors[5]->id, 'modality' => 'chest_xray', 'findings' => 'Clear lung fields, no infiltrates.', 'impression' => 'Normal chest X-ray', 'status' => 'verified', 'report_date' => today()->subDay()]);
        RadiologyReport::create(['report_no' => 'RAD-0002', 'patient_id' => $patients[0]->id, 'doctor_id' => $doctors[5]->id, 'modality' => 'ultrasound', 'findings' => 'Pending scan', 'status' => 'pending', 'report_date' => today()]);

        // Pharmacy
        $meds = collect([
            ['Paracetamol 500mg', 'Paracetamol', 'analgesic', 'strip', 500, 200, 50],
            ['Amoxicillin 250mg', 'Amoxicillin', 'antibiotic', 'strip', 1200, 400, 30],
            ['ORS Sachet', 'Oral Rehydration Salts', 'general', 'sachet', 200, 80, 100],
            ['Metformin 500mg', 'Metformin', 'chronic', 'strip', 300, 150, 40],
            ['ORS+ Zinc', 'Zinc Sulphate', 'general', 'strip', 450, 200, 25],
            ['Artemether Injection', 'Artemether', 'antimalarial', 'vial', 2500, 1000, 10],
        ])->map(fn ($m) => Medicine::create(['name' => $m[0], 'generic_name' => $m[1], 'category' => $m[2], 'unit' => $m[3], 'price' => $m[4], 'cost_price' => $m[5], 'reorder_level' => $m[6], 'status' => 'active']));
        foreach ($meds as $i => $med) {
            MedicineBatch::create(['medicine_id' => $med->id, 'batch_no' => 'BATCH-'.($i + 1).'A', 'expiry_date' => today()->addMonths(6 + $i), 'qty' => 200 - $i * 30, 'price' => $med->price]);
        }
        MedicineBatch::create(['medicine_id' => $meds[0]->id, 'batch_no' => 'OLD-EXP', 'expiry_date' => today()->subDays(10), 'qty' => 15, 'price' => 400]);
        $supplier = Supplier::create(['name' => 'MediSupply Ltd', 'contact_person' => 'Sales Rep', 'phone' => '08012345678', 'email' => 'sales@medisupply.com', 'address' => 'Lagos']);
        $po = PurchaseOrder::create(['po_no' => 'PO-0001', 'supplier_id' => $supplier->id, 'date' => today()->subDays(5), 'status' => 'received', 'total' => 150000]);
        PurchaseOrderItem::create(['purchase_order_id' => $po->id, 'medicine_id' => $meds[0]->id, 'qty' => 500, 'unit_cost' => 300]);
        $sale = PharmacySale::create(['sale_no' => 'RX-0001', 'patient_id' => $patients[1]->id, 'customer_name' => 'Jane Smith', 'date' => today(), 'status' => 'completed', 'payment_method' => 'cash', 'total' => 1700, 'discount' => 0]);
        PharmacySaleItem::create(['pharmacy_sale_id' => $sale->id, 'medicine_id' => $meds[0]->id, 'qty' => 2, 'unit_price' => 500, 'amount' => 1000]);
        PharmacySaleItem::create(['pharmacy_sale_id' => $sale->id, 'medicine_id' => $meds[2]->id, 'qty' => 1, 'unit_price' => 200, 'amount' => 200]);

        // Blood bank
        $donor = BloodDonor::create(['name' => 'Volunteer Donor', 'patient_id' => $patients[4]->id, 'group' => 'O+', 'last_donation' => today()->subDays(60), 'next_eligible' => today()->addDays(120), 'phone' => '08077776666']);
        foreach (['O+', 'A+', 'B+', 'AB+', 'O-'] as $i => $g) {
            BloodUnit::create(['bag_id' => 'BAG-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT), 'group' => $g, 'collection_date' => today()->subDays($i * 3), 'expiry_date' => today()->addDays(35 - $i * 3), 'source' => 'donor', 'status' => 'available', 'donor_id' => $i === 0 ? $donor->id : null]);
        }
        BloodRequisition::create(['req_no' => 'BLOOD-0001', 'patient_id' => $patients[0]->id, 'doctor_id' => $doctors[4]->id, 'group' => 'O+', 'units' => 2, 'status' => 'issued', 'req_date' => today()->subDay(), 'issued_unit_id' => BloodUnit::where('group', 'O+')->value('id')]);

        // OT
        $otRoom = OtRoom::create(['name' => 'OT-1', 'type' => 'general']);
        OtRoom::create(['name' => 'OT-2', 'type' => 'emergency']);
        OtSurgery::create(['surgery_no' => 'SUR-0001', 'patient_id' => $patients[3]->id, 'surgeon_id' => $doctors[2]->id, 'anaesthetist_id' => $doctors[4]->id, 'ot_room_id' => $otRoom->id, 'scheduled_at' => today()->addDay().' 09:00', 'duration_mins' => 90, 'type' => 'elective', 'status' => 'scheduled', 'notes' => 'Appendectomy']);

        // Accounts
        $heads = [
            ['Billing Counter 1', 'income', 'Billing'], ['Billing Counter 2', 'income', 'Billing'],
            ['bKash Account', 'asset', 'Cash'], ['Office Cash', 'asset', 'Cash'],
            ['Pharmacy Counter', 'asset', 'Cash'], ['Taka Cash', 'asset', 'Cash'],
            ['Pathology Income', 'income', 'Revenue'], ['Consultation Income', 'income', 'Revenue'],
            ['OPD Expenses', 'expense', 'Operations'], ['Public Relation Expenses', 'expense', 'Marketing'],
            ['Salaries Expense', 'expense', 'HR'], ['Medical Supplies', 'expense', 'Operations'],
        ];
        foreach ($heads as $h) {
            AccountHead::create(['name' => $h[0], 'type' => $h[1], 'group' => $h[2]]);
        }
        $receipt = Voucher::create(['voucher_no' => 'VCH-0001', 'type' => 'receipt', 'patient_id' => $patients[0]->id, 'date' => today(), 'reference' => 'RCP-001', 'narration' => 'Partial payment against INV-0001', 'status' => 'posted']);
        VoucherEntry::create(['voucher_id' => $receipt->id, 'account_head_id' => AccountHead::where('name', 'Office Cash')->value('id'), 'debit' => 10000, 'credit' => 0]);
        VoucherEntry::create(['voucher_id' => $receipt->id, 'account_head_id' => AccountHead::where('name', 'Billing Counter 1')->value('id'), 'debit' => 0, 'credit' => 10000]);
        InvoicePayment::create(['invoice_id' => $invoice->id, 'amount' => 10000, 'method' => 'cash', 'date' => today(), 'received_by' => 'Receptionist']);
        $invoice->update(['amount_received' => 10000, 'status' => 'partial']);

        // HRM extras
        $nursing = $hrDepts[0];
        $desigNurse = Designation::create(['hr_department_id' => $nursing->id, 'name' => 'Registered Nurse']);
        Designation::create(['hr_department_id' => $nursing->id, 'name' => 'Staff Nurse']);
        Designation::create(['hr_department_id' => $hrDepts[1]->id, 'name' => 'Records Officer']);
        $shiftM = Shift::create(['name' => 'Morning', 'start_time' => '08:00', 'end_time' => '16:00', 'late_tolerance' => 10]);
        $shiftE = Shift::create(['name' => 'Evening', 'start_time' => '14:00', 'end_time' => '22:00', 'late_tolerance' => 10]);
        $shiftN = Shift::create(['name' => 'Night', 'start_time' => '22:00', 'end_time' => '06:00', 'late_tolerance' => 15]);
        foreach ($employees->take(4) as $i => $e) {
            EmployeeShift::create(['employee_id' => $e->id, 'shift_id' => [$shiftM->id, $shiftM->id, $shiftE->id, $shiftN->id][$i], 'effective_from' => today()->subMonth()]);
        }
        Holiday::create(['date' => today()->addDays(10)->startOfMonth()->addDays(14), 'name' => 'Public Holiday']);
        SalaryStructure::create(['name' => 'Nurse Grade II', 'designation_id' => $desigNurse->id, 'basic_salary' => 250000, 'hra' => 50000, 'medical_allowance' => 15000, 'transport_allowance' => 10000, 'food_allowance' => 8000, 'night_allowance' => 0, 'pf_percent' => 8, 'tax_percent' => 5]);
        EmployeeLoan::create(['employee_id' => $employees[0]->id, 'type' => 'loan', 'amount' => 200000, 'installments' => 10, 'installment_amount' => 20000, 'status' => 'approved', 'approved_at' => today()->subDays(30)]);
        EmployeeLoan::create(['employee_id' => $employees[2]->id, 'type' => 'advance', 'amount' => 50000, 'installments' => 1, 'installment_amount' => 50000, 'status' => 'pending']);

        // LIS machines + results feed
        $m1 = LabMachine::create(['name' => 'BS620M', 'model' => 'Mindray BS620M', 'department' => 'Biochemistry', 'protocol' => 'tcp', 'ip_address' => '192.168.1.201', 'port' => 5000, 'enabled' => true, 'status' => 'online', 'last_sync_at' => now()->subMinutes(5)]);
        $m2 = LabMachine::create(['name' => 'CL2600i', 'model' => 'Mindray CL2600i', 'department' => 'Chemistry', 'protocol' => 'hl7', 'ip_address' => '192.168.1.202', 'port' => 5001, 'enabled' => true, 'status' => 'online', 'last_sync_at' => now()->subMinutes(12)]);
        LabMachine::create(['name' => 'MS80', 'model' => 'Mindray MS80', 'department' => 'Hematology', 'protocol' => 'astm', 'ip_address' => '192.168.1.203', 'port' => 5002, 'enabled' => false, 'status' => 'offline']);
        foreach ([['WBC', '7.2', '10^3/uL', '4-11', 'normal'], ['RBC', '4.8', '10^6/uL', '4-5.5', 'normal'], ['Hemoglobin', '14.1', 'g/dL', '12-16', 'normal'], ['Glucose', '112', 'mg/dL', '70-100', 'high'], ['Cholesterol', '205', 'mg/dL', '<200', 'high'], ['Creatinine', '0.9', 'mg/dL', '0.6-1.2', 'normal']] as $i => $r) {
            AnalyzerResult::create(['machine_id' => $i < 3 ? $m2->id : $m1->id, 'lab_order_id' => $order->id, 'lab_id' => $order->order_no, 'patient_name' => $patients[0]->full_name, 'parameter' => $r[0], 'result_value' => $r[1], 'unit' => $r[2], 'reference_range' => $r[3], 'flag' => $r[4], 'received_at' => now()->subMinutes($i * 7)]);
        }
        IntegrationLog::create(['machine_id' => $m1->id, 'direction' => 'outbound', 'lab_id' => $order->order_no, 'message' => 'ORM|LAB-0001|CBC+GLU|PID|1|DOE^JOHN', 'status' => 'ok']);
        IntegrationLog::create(['machine_id' => $m1->id, 'direction' => 'inbound', 'lab_id' => $order->order_no, 'message' => 'OBR|LAB-0001|CBC results received', 'status' => 'ok']);

        // Certificates extras
        DischargeSummary::create(['summary_no' => 'DSC-0001', 'patient_id' => $patients[0]->id, 'admission_id' => $admission->id, 'doctor_id' => $doctors[0]->id, 'admission_date' => today()->subDays(3), 'discharge_date' => today(), 'diagnosis' => 'Observation after fall — no fracture', 'treatment_given' => 'IV fluids, observation', 'condition_on_discharge' => 'Stable, ambulatory', 'advice' => 'Rest 1 week, review after 7 days', 'status' => 'issued']);
        MedicalCertificate::create(['certificate_no' => 'MED-0001', 'patient_id' => $patients[1]->id, 'doctor_id' => $doctors[0]->id, 'purpose' => 'Sick leave — 3 days', 'issue_date' => today(), 'valid_until' => today()->addDays(3), 'notes' => 'Fit to resume work after rest', 'status' => 'issued']);

        // SMS log samples
        SmsLog::create(['recipient' => '08011112222', 'message' => 'Your appointment is confirmed for tomorrow 10:00 AM with Dr. Sarah Connor. Token: TOK-0001', 'status' => 'sent', 'event' => 'appointment_reminder']);
        SmsLog::create(['recipient' => '08033334444', 'message' => 'Your lab report for order LAB-0001 is ready. Visit the hospital or check the portal.', 'status' => 'sent', 'event' => 'report_ready']);

        // ============ ZKTeco biometric ============
        foreach ($employees->take(4) as $i => $e) {
            $e->update(['zk_user_id' => 'ZK-'.str_pad($i + 1, 3, '0', STR_PAD_LEFT)]);
        }
        $devMain = ZkDevice::create(['name' => 'Main Gate K40', 'model' => 'K40', 'ip_address' => '192.168.1.201', 'port' => 4370, 'serial_no' => 'ZK48201134', 'location' => 'Main Entrance', 'poll_interval_minutes' => 5, 'enabled' => true, 'simulator' => true, 'status' => 'online', 'last_sync_at' => now()->subMinutes(4)]);
        ZkDevice::create(['name' => 'ICU Face Terminal', 'model' => 'SpeedFace-V5L', 'ip_address' => '192.168.1.99', 'port' => 4370, 'serial_no' => 'SF99201', 'location' => 'ICU Wing', 'poll_interval_minutes' => 10, 'enabled' => true, 'simulator' => false, 'status' => 'offline']);

        // Simulate a pull + attendance processing so dashboards have data
        ZkClient::for($devMain)->pull(now()->subDays(2));
        app(AttendanceProcessor::class)->process();
        ZkSyncLog::create(['device_id' => $devMain->id, 'event' => 'enroll', 'message' => 'Pushed 4 employee record(s) to Main Gate K40', 'status' => 'ok']);

        // ============ Doctor EMR / OPD queue ============
        $emrPatients = $patients->take(5)->values();
        $emrDoctors = $doctors->take(3)->values();
        $today = today();
        $tokenStatuses = ['waiting', 'waiting', 'called', 'with_doctor', 'done'];
        $tokens = collect();
        foreach ($emrPatients as $i => $p) {
            $tokens->push(OpdToken::create([
                'patient_id' => $p->id,
                'doctor_id' => $emrDoctors[$i % 3]->id,
                'department_id' => $emrDoctors[$i % 3]->department_id,
                'date' => $today,
                'token_no' => 'T-'.str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'status' => $tokenStatuses[$i],
                'emergency' => $i === 4,
            ]));
        }

        // one completed EMR visit with vitals, history, Rx, investigations
        $rxMeds = Medicine::take(3)->values();
        $v1 = Visit::create([
            'patient_id' => $emrPatients[0]->id,
            'doctor_id' => $emrDoctors[0]->id,
            'opd_token_id' => $tokens[0]->id,
            'visit_date' => $today,
            'queue_status' => 'done', 'started_at' => $today->copy()->setTime(9, 5), 'ended_at' => $today->copy()->setTime(9, 22),
            'consultation_minutes' => 17,
            'chief_complaint' => 'Fever and headache for 3 days',
            'complaint_tags' => 'Fever,Headache,Fatigue',
            'vitals' => ['bp_s' => 128, 'bp_d' => 82, 'pulse' => 96, 'temp' => 38.4, 'weight' => 64, 'height' => 165, 'bmi' => 23.5, 'spo2' => 98, 'sugar' => 110],
            'pmh' => 'None significant',
            'drug_allergy' => 'Penicillin — rash',
            'family_history' => 'Father — hypertension',
            'social_history' => 'Non-smoker, occasional alcohol',
            'pe_findings' => 'CVS: S1S2 normal. RS: bilateral air entry equal, no crepitations. Abdomen: soft, non-tender.',
            'provisional_diagnosis' => 'Acute upper respiratory tract infection',
            'final_diagnosis' => 'Acute URI with viral fever',
            'icd10_code' => 'J06', 'icd10_desc' => 'Acute upper respiratory infection',
            'advice' => 'Plenty of fluids, rest. Review if fever persists beyond 3 days.',
            'follow_up_date' => $today->copy()->addDays(3),
            'fee' => 25, 'prescription' => 'See items',
        ]);
        foreach ([['Paracetamol 500mg', '1-0-1', '5 days', 'PO', 'after food', 15],
            ['Amoxicillin 500mg', '1-0-1', '5 days', 'PO', '', 21],
            ['ORS sachet', '1-0-1', '3 days', 'PO', '', 9]] as $i => $r) {
            $visitRx = PrescriptionItem::create([
                'visit_id' => $v1->id, 'medicine_id' => $rxMeds[$i % 3]->id,
                'name' => $r[0], 'dose' => $r[0] ? '500mg' : null, 'frequency' => $r[1],
                'duration' => $r[2], 'route' => $r[3], 'instruction' => $r[4], 'qty' => $r[5], 'sort' => $i,
            ]);
        }
        $lo = LabOrder::create(['order_no' => 'LAB-EMR1', 'patient_id' => $emrPatients[0]->id, 'doctor_id' => $emrDoctors[0]->id, 'visit_id' => $v1->id, 'order_date' => $today, 'status' => 'ordered', 'notes' => 'Ordered from EMR visit #'.$v1->id]);
        foreach (LabTest::take(2)->get() as $lt) {
            LabOrderItem::create(['lab_order_id' => $lo->id, 'lab_test_id' => $lt->id, 'price' => $lt->price]);
        }

        // one in-progress visit
        $v2 = Visit::create([
            'patient_id' => $emrPatients[3]->id, 'doctor_id' => $emrDoctors[1]->id,
            'opd_token_id' => $tokens[3]->id, 'visit_date' => $today,
            'queue_status' => 'in_consultation', 'started_at' => $today->copy()->setTime(10, 40),
            'chief_complaint' => 'Abdominal pain', 'vitals' => ['bp_s' => 118, 'bp_d' => 76, 'pulse' => 88, 'temp' => 37.1],
        ]);

        // a reusable template
        $tpl = PrescriptionTemplate::create(['name' => 'URTI — Adult', 'notes' => 'Common cold/flu starter pack', 'created_by' => 1]);
        foreach ([['Paracetamol 500mg', '500mg', '1-0-1', '3 days', 'PO', 'after food', 9],
            ['Cetirizine 10mg', '10mg', '0-0-1', '5 days', 'PO', 'at night', 5],
            ['Vitamin C 500mg', '500mg', '1-0-1', '7 days', 'PO', '', 7]] as $i => $r) {
            $tpl->items()->create(['medicine_id' => $rxMeds[$i % 3]->id, 'name' => $r[0], 'dose' => $r[1], 'frequency' => $r[2], 'duration' => $r[3], 'route' => $r[4], 'instruction' => $r[5], 'qty' => $r[6], 'sort' => $i]);
        }
    }
}
