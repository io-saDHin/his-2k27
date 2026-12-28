<?php

use App\Models\AccountHead;
use App\Models\Admission;
use App\Models\Ambulance;
use App\Models\AmbulanceTrip;
use App\Models\AnalyzerResult;
use App\Models\Appointment;
use App\Models\Asset;
use App\Models\AssetTransaction;
use App\Models\Attendance;
use App\Models\AttendanceRawLog;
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
use App\Models\DiscountType;
use App\Models\Doctor;
use App\Models\DoctorLeaveRequest;
use App\Models\DoctorNotification;
use App\Models\DoctorSchedule;
use App\Models\Document;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\EmployeeShift;
use App\Models\FamilyMember;
use App\Models\Guarantor;
use App\Models\HealthCard;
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
use App\Models\OfficeTicket;
use App\Models\OpdToken;
use App\Models\OtRoom;
use App\Models\OtSurgery;
use App\Models\Party;
use App\Models\Patient;
use App\Models\Payroll;
use App\Models\PharmacySale;
use App\Models\PharmacySaleItem;
use App\Models\PortalNotification;
use App\Models\PortalRequest;
use App\Models\PortalUser;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RadiologyReport;
use App\Models\Referral;
use App\Models\ReferralAgent;
use App\Models\Refund;
use App\Models\SalaryStructure;
use App\Models\ServiceStatusDefinition;
use App\Models\ServiceStatusEvent;
use App\Models\Shift;
use App\Models\SmsLog;
use App\Models\StaffNotification;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Visit;
use App\Models\Voucher;
use App\Models\VoucherEntry;
use App\Models\Ward;
use App\Models\WebsitePage;
use App\Models\WebsitePost;
use App\Models\ZkDevice;
use App\Models\ZkSyncLog;

/*
|--------------------------------------------------------------------------
| HIS module definitions
|--------------------------------------------------------------------------
|
| Each module is a CRUD resource rendered by ModuleController.
|
| Field types: text, number, date, textarea, select, checkbox, relation
| relation fields: ['type' => 'relation', 'model' => X::class, 'label' => 'attr']
| 'auto' => 'PREFIX' auto-generates a zero-padded number column on create.
| 'columns' => fields shown in the index table (defaults to first 5 fields).
| 'group' => sidebar group name.
|
*/

$gender = ['type' => 'select', 'options' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other']];
$status = fn (array $options) => ['type' => 'select', 'options' => $options];

return [
    'modules' => [

        // ---------------- Core HIS ----------------
        'patients' => [
            'name' => 'Patients', 'group' => 'Hospital', 'model' => Patient::class, 'icon' => 'P',
            'auto' => ['patient_no' => 'PAT'],
            'fields' => [
                'full_name' => ['type' => 'text', 'required' => true],
                'gender' => $gender + ['required' => true],
                'dob' => ['type' => 'date', 'required' => true],
                'blood_group' => ['type' => 'select', 'options' => ['A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-', 'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-']],
                'phone' => ['type' => 'text'],
                'email' => ['type' => 'text'],
                'address' => ['type' => 'textarea'],
                'emergency_contact' => ['type' => 'text'],
                'contact_name' => ['type' => 'text'],
                'contact_number' => ['type' => 'text'],
                'religion' => ['type' => 'text'],
                'profession' => ['type' => 'text'],
                'family_no' => ['type' => 'text'],
                'house_no' => ['type' => 'text'],
                'insurance_no' => ['type' => 'text'],
                'is_foreign' => ['type' => 'checkbox'],
                'country' => ['type' => 'text'],
                'passport_no' => ['type' => 'text'],
                'status' => $status(['active' => 'Active', 'inactive' => 'Inactive']),
            ],
            'columns' => ['patient_no', 'full_name', 'gender', 'dob', 'phone', 'country', 'status'],
        ],

        'doctors' => [
            'name' => 'Doctors', 'group' => 'Hospital', 'model' => Doctor::class, 'icon' => 'D',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'department_id' => ['type' => 'relation', 'model' => Department::class, 'label' => 'name', 'required' => true],
                'specialization' => ['type' => 'text'],
                'phone' => ['type' => 'text'],
                'email' => ['type' => 'text'],
                'license_no' => ['type' => 'text'],
                'consultation_fee' => ['type' => 'number'],
                'status' => $status(['active' => 'Active', 'on_leave' => 'On Leave', 'inactive' => 'Inactive']),
            ],
            'columns' => ['name', 'department_id', 'specialization', 'phone', 'consultation_fee', 'status'],
        ],

        'departments' => [
            'name' => 'Departments', 'group' => 'Hospital', 'model' => Department::class, 'icon' => 'DP',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'code' => ['type' => 'text', 'required' => true],
                'head' => ['type' => 'text'],
                'location' => ['type' => 'text'],
            ],
            'columns' => ['code', 'name', 'head', 'location'],
        ],

        'appointments' => [
            'name' => 'Appointments', 'group' => 'Hospital', 'model' => Appointment::class, 'icon' => 'A',
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name', 'required' => true],
                'department_id' => ['type' => 'relation', 'model' => Department::class, 'label' => 'name'],
                'appointment_date' => ['type' => 'date', 'required' => true],
                'time' => ['type' => 'text'],
                'type' => $status(['consultation' => 'Consultation', 'follow_up' => 'Follow-up', 'checkup' => 'Check-up', 'emergency' => 'Emergency']),
                'status' => $status(['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'No Show']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['patient_id', 'doctor_id', 'appointment_date', 'time', 'type', 'status'],
        ],

        'doctor_schedules' => [
            'name' => 'Doctor Roster', 'group' => 'Hospital', 'model' => DoctorSchedule::class, 'icon' => 'RS',
            'fields' => [
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name', 'required' => true],
                'department_id' => ['type' => 'relation', 'model' => Department::class, 'label' => 'name'],
                'day_of_week' => $status(['0' => 'Sunday', '1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday', '6' => 'Saturday']),
                'shift_id' => ['type' => 'relation', 'model' => Shift::class, 'label' => 'name'],
                'start_time' => ['type' => 'text'],
                'end_time' => ['type' => 'text'],
                'room' => ['type' => 'text'],
                'substitute_doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name'],
                'is_active' => ['type' => 'checkbox'],
            ],
            'columns' => ['doctor_id', 'day_of_week', 'shift_id', 'start_time', 'end_time', 'room', 'substitute_doctor_id', 'is_active'],
        ],

        'doctor_leave_requests' => [
            'name' => 'Doctor Leave Requests', 'group' => 'Doctor Portal', 'model' => DoctorLeaveRequest::class, 'icon' => 'DL',
            'fields' => [
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name', 'required' => true],
                'type' => $status(['leave' => 'Leave', 'schedule_change' => 'Schedule Change']),
                'from_date' => ['type' => 'date', 'required' => true],
                'to_date' => ['type' => 'date', 'required' => true],
                'reason' => ['type' => 'textarea'],
                'status' => $status(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']),
                'review_note' => ['type' => 'textarea'],
            ],
            'columns' => ['doctor_id', 'type', 'from_date', 'to_date', 'status', 'created_at' => 'created_at'],
        ],

        'doctor_notifications' => [
            'name' => 'Doctor Notifications', 'group' => 'Doctor Portal', 'model' => DoctorNotification::class, 'icon' => 'DN',
            'fields' => [
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name'],
                'type' => ['type' => 'text'],
                'title' => ['type' => 'text'],
                'body' => ['type' => 'textarea'],
                'link' => ['type' => 'text'],
                'read_at' => ['type' => 'text'],
            ],
            'columns' => ['doctor_id', 'type', 'title', 'read_at', 'created_at' => 'created_at'],
        ],

        'staff_notifications' => [
            'name' => 'Staff Notifications', 'group' => 'Doctor Portal', 'model' => StaffNotification::class, 'icon' => 'SN',
            'fields' => [
                'user_id' => ['type' => 'relation', 'model' => User::class, 'label' => 'name'],
                'department_id' => ['type' => 'relation', 'model' => Department::class, 'label' => 'name'],
                'type' => ['type' => 'text'],
                'title' => ['type' => 'text'],
                'body' => ['type' => 'textarea'],
                'link' => ['type' => 'text'],
                'read_at' => ['type' => 'text'],
            ],
            'columns' => ['user_id', 'type', 'title', 'read_at', 'created_at' => 'created_at'],
        ],

        'visits' => [
            'name' => 'Consultations', 'group' => 'Hospital', 'model' => Visit::class, 'icon' => 'V',
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name', 'required' => true],
                'visit_date' => ['type' => 'date', 'required' => true],
                'symptoms' => ['type' => 'textarea'],
                'diagnosis' => ['type' => 'textarea'],
                'prescription' => ['type' => 'textarea'],
                'fee' => ['type' => 'number'],
            ],
            'columns' => ['patient_id', 'doctor_id', 'visit_date', 'fee'],
        ],

        'wards' => [
            'name' => 'Wards', 'group' => 'Hospital', 'model' => Ward::class, 'icon' => 'W',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'type' => $status(['male_ward' => 'Male Ward', 'female_ward' => 'Female Ward', 'single_cabin' => 'Single Cabin', 'double_cabin' => 'Double Cabin', 'post_op' => 'Post Operative', 'ac_cabin' => 'AC Cabin', 'icu' => 'ICU', 'nicu' => 'NICU', 'general' => 'General', 'private' => 'Private', 'emergency' => 'Emergency', 'maternity' => 'Maternity']),
                'capacity' => ['type' => 'number'],
                'charge_per_day' => ['type' => 'number'],
            ],
            'columns' => ['name', 'type', 'capacity', 'charge_per_day'],
        ],

        'beds' => [
            'name' => 'Beds', 'group' => 'Hospital', 'model' => Bed::class, 'icon' => 'B',
            'fields' => [
                'ward_id' => ['type' => 'relation', 'model' => Ward::class, 'label' => 'name', 'required' => true],
                'bed_no' => ['type' => 'text', 'required' => true],
                'status' => $status(['available' => 'Available', 'occupied' => 'Occupied', 'maintenance' => 'Maintenance']),
            ],
            'columns' => ['ward_id', 'bed_no', 'status'],
        ],

        'admissions' => [
            'name' => 'Admissions', 'group' => 'Hospital', 'model' => Admission::class, 'icon' => 'AD',
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name'],
                'ward_id' => ['type' => 'relation', 'model' => Ward::class, 'label' => 'name'],
                'bed_id' => ['type' => 'relation', 'model' => Bed::class, 'label' => 'bed_no'],
                'admission_date' => ['type' => 'date', 'required' => true],
                'discharge_date' => ['type' => 'date'],
                'reason' => ['type' => 'textarea'],
                'status' => $status(['admitted' => 'Admitted', 'discharged' => 'Discharged', 'transferred' => 'Transferred']),
            ],
            'columns' => ['patient_id', 'doctor_id', 'ward_id', 'admission_date', 'discharge_date', 'status'],
        ],

        'invoices' => [
            'name' => 'Invoices', 'group' => 'Billing', 'model' => Invoice::class, 'icon' => 'I',
            'auto' => ['invoice_no' => 'INV'],
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'admission_id' => ['type' => 'relation', 'model' => Admission::class, 'label' => 'id'],
                'date' => ['type' => 'date', 'required' => true],
                'subtotal' => ['type' => 'number'],
                'tax' => ['type' => 'number'],
                'discount' => ['type' => 'number'],
                'total' => ['type' => 'number'],
                'amount_received' => ['type' => 'number'],
                'status' => $status(['unpaid' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid', 'cancelled' => 'Cancelled']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['invoice_no', 'patient_id', 'date', 'total', 'status'],
        ],

        'invoice_items' => [
            'name' => 'Invoice Items', 'group' => 'Billing', 'model' => InvoiceItem::class, 'icon' => 'II',
            'fields' => [
                'invoice_id' => ['type' => 'relation', 'model' => Invoice::class, 'label' => 'invoice_no', 'required' => true],
                'description' => ['type' => 'text', 'required' => true],
                'quantity' => ['type' => 'number', 'required' => true],
                'unit_price' => ['type' => 'number', 'required' => true],
                'amount' => ['type' => 'number', 'required' => true],
            ],
            'columns' => ['invoice_id', 'description', 'quantity', 'unit_price', 'amount'],
        ],

        // ---------------- LIS ----------------
        'lab_tests' => [
            'name' => 'Lab Tests', 'group' => 'LIS', 'model' => LabTest::class, 'icon' => 'LT',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'code' => ['type' => 'text', 'required' => true],
                'category' => $status(['hematology' => 'Hematology', 'biochemistry' => 'Biochemistry', 'microbiology' => 'Microbiology', 'immunology' => 'Immunology', 'pathology' => 'Pathology', 'other' => 'Other']),
                'price' => ['type' => 'number'],
                'turnaround_hours' => ['type' => 'number'],
            ],
            'columns' => ['code', 'name', 'category', 'price', 'turnaround_hours'],
        ],

        'lab_orders' => [
            'name' => 'Lab Orders', 'group' => 'LIS', 'model' => LabOrder::class, 'icon' => 'LO',
            'auto' => ['order_no' => 'LAB'],
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name'],
                'order_date' => ['type' => 'date', 'required' => true],
                'status' => $status(['ordered' => 'Queued', 'sent' => 'Sent to Analyzer', 'collected' => 'Sample Collected', 'in_progress' => 'Processing', 'result_received' => 'Result Received', 'completed' => 'Completed', 'cancelled' => 'Cancelled']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['order_no', 'patient_id', 'doctor_id', 'order_date', 'status'],
        ],

        'lab_order_items' => [
            'name' => 'Order Tests', 'group' => 'LIS', 'model' => LabOrderItem::class, 'icon' => 'LI',
            'fields' => [
                'lab_order_id' => ['type' => 'relation', 'model' => LabOrder::class, 'label' => 'order_no', 'required' => true],
                'lab_test_id' => ['type' => 'relation', 'model' => LabTest::class, 'label' => 'name', 'required' => true],
                'price' => ['type' => 'number'],
            ],
            'columns' => ['lab_order_id', 'lab_test_id', 'price'],
        ],

        'lab_results' => [
            'name' => 'Lab Results', 'group' => 'LIS', 'model' => LabResult::class, 'icon' => 'LR',
            'fields' => [
                'lab_order_id' => ['type' => 'relation', 'model' => LabOrder::class, 'label' => 'order_no', 'required' => true],
                'lab_test_id' => ['type' => 'relation', 'model' => LabTest::class, 'label' => 'name', 'required' => true],
                'result_value' => ['type' => 'text'],
                'unit' => ['type' => 'text'],
                'normal_range' => ['type' => 'text'],
                'status' => $status(['pending' => 'Draft', 'completed' => 'Resulted', 'verified' => 'Verified', 'delivered' => 'Delivered']),
                'tested_by' => ['type' => 'text'],
                'tested_at' => ['type' => 'date'],
                'remarks' => ['type' => 'textarea'],
            ],
            'columns' => ['lab_order_id', 'lab_test_id', 'result_value', 'unit', 'normal_range', 'status'],
        ],

        // ---------------- Status Tracking ----------------
        'service_status_definitions' => [
            'name' => 'Status Definitions', 'group' => 'Status Tracking', 'model' => ServiceStatusDefinition::class, 'icon' => 'SD',
            'fields' => [
                'code' => ['type' => 'text', 'required' => true],
                'name' => ['type' => 'text', 'required' => true],
                'description' => ['type' => 'textarea'],
                'sort_order' => ['type' => 'number'],
                'color' => ['type' => 'text'],
                'is_exception' => ['type' => 'checkbox'],
                'active' => ['type' => 'checkbox'],
            ],
            'columns' => ['code', 'name', 'sort_order', 'is_exception', 'active'],
        ],

        'service_status_events' => [
            'name' => 'Status Events', 'group' => 'Status Tracking', 'model' => ServiceStatusEvent::class, 'icon' => 'SE',
            'fields' => [
                'status_code' => ['type' => 'text', 'required' => true],
                'status_name' => ['type' => 'text', 'required' => true],
                'remarks' => ['type' => 'textarea'],
                'department' => ['type' => 'text'],
            ],
            'columns' => ['trackable_type', 'trackable_id', 'status_code', 'status_name', 'changed_by', 'created_at'],
        ],

        // ---------------- HRM ----------------
        'hr_departments' => [
            'name' => 'HR Departments', 'group' => 'HRM', 'model' => HrDepartment::class, 'icon' => 'HD',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'head' => ['type' => 'text'],
            ],
            'columns' => ['name', 'head'],
        ],

        'employees' => [
            'name' => 'Employees', 'group' => 'HRM', 'model' => Employee::class, 'icon' => 'E',
            'auto' => ['employee_no' => 'EMP'],
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'hr_department_id' => ['type' => 'relation', 'model' => HrDepartment::class, 'label' => 'name', 'required' => true],
                'position' => ['type' => 'text', 'required' => true],
                'joining_date' => ['type' => 'date', 'required' => true],
                'phone' => ['type' => 'text'],
                'zk_user_id' => ['type' => 'text'],
                'email' => ['type' => 'text'],
                'basic_salary' => ['type' => 'number'],
                'status' => $status(['active' => 'Active', 'resigned' => 'Resigned', 'terminated' => 'Terminated', 'on_leave' => 'On Leave']),
            ],
            'columns' => ['employee_no', 'name', 'hr_department_id', 'position', 'joining_date', 'zk_user_id', 'basic_salary', 'status'],
        ],

        'attendances' => [
            'name' => 'Attendance', 'group' => 'HRM', 'model' => Attendance::class, 'icon' => 'AT',
            'fields' => [
                'employee_id' => ['type' => 'relation', 'model' => Employee::class, 'label' => 'name', 'required' => true],
                'date' => ['type' => 'date', 'required' => true],
                'check_in' => ['type' => 'text'],
                'check_out' => ['type' => 'text'],
                'status' => $status(['present' => 'Present', 'late' => 'Late', 'early_leave' => 'Early Leave', 'overtime' => 'Overtime', 'half_day' => 'Half Day', 'absent' => 'Absent', 'leave' => 'Leave', 'holiday' => 'Holiday']),
                'working_hours' => ['type' => 'number'],
                'late_minutes' => ['type' => 'number'],
                'overtime_hours' => ['type' => 'number'],
                'source' => $status(['manual' => 'Manual', 'zkteco' => 'ZKTeco', 'leave' => 'Leave']),
            ],
            'columns' => ['employee_id', 'date', 'check_in', 'check_out', 'status', 'working_hours', 'late_minutes', 'overtime_hours', 'source'],
        ],

        'leave_requests' => [
            'name' => 'Leave Requests', 'group' => 'HRM', 'model' => LeaveRequest::class, 'icon' => 'LV',
            'fields' => [
                'employee_id' => ['type' => 'relation', 'model' => Employee::class, 'label' => 'name', 'required' => true],
                'type' => $status(['casual' => 'Casual', 'sick' => 'Sick', 'annual' => 'Annual', 'maternity' => 'Maternity', 'paternity' => 'Paternity', 'other' => 'Other']),
                'from_date' => ['type' => 'date', 'required' => true],
                'to_date' => ['type' => 'date', 'required' => true],
                'reason' => ['type' => 'textarea'],
                'status' => $status(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']),
            ],
            'columns' => ['employee_id', 'type', 'from_date', 'to_date', 'status'],
        ],

        'payrolls' => [
            'name' => 'Payroll', 'group' => 'HRM', 'model' => Payroll::class, 'icon' => 'PR',
            'fields' => [
                'employee_id' => ['type' => 'relation', 'model' => Employee::class, 'label' => 'name', 'required' => true],
                'month' => ['type' => 'number', 'required' => true],
                'year' => ['type' => 'number', 'required' => true],
                'basic_salary' => ['type' => 'number'],
                'allowances' => ['type' => 'number'],
                'deductions' => ['type' => 'number'],
                'net_salary' => ['type' => 'number'],
                'status' => $status(['pending' => 'Pending', 'paid' => 'Paid', 'cancelled' => 'Cancelled']),
                'paid_at' => ['type' => 'date'],
            ],
            'columns' => ['employee_id', 'month', 'year', 'net_salary', 'status'],
        ],

        // ---------------- Cafeteria ----------------
        'cafeteria_items' => [
            'name' => 'Menu Items', 'group' => 'Cafeteria', 'model' => CafeteriaItem::class, 'icon' => 'CI',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'category' => $status(['food' => 'Food', 'beverage' => 'Beverage', 'snack' => 'Snack', 'dessert' => 'Dessert']),
                'price' => ['type' => 'number', 'required' => true],
                'available' => ['type' => 'checkbox'],
            ],
            'columns' => ['name', 'category', 'price', 'available'],
        ],

        'cafeteria_orders' => [
            'name' => 'Cafeteria Orders', 'group' => 'Cafeteria', 'model' => CafeteriaOrder::class, 'icon' => 'CO',
            'auto' => ['order_no' => 'CAF'],
            'fields' => [
                'customer_name' => ['type' => 'text', 'required' => true],
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name'],
                'order_date' => ['type' => 'date', 'required' => true],
                'status' => $status(['pending' => 'Pending', 'preparing' => 'Preparing', 'served' => 'Served', 'cancelled' => 'Cancelled']),
                'total' => ['type' => 'number'],
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['order_no', 'customer_name', 'patient_id', 'order_date', 'total', 'status'],
        ],

        'cafeteria_order_items' => [
            'name' => 'Order Lines', 'group' => 'Cafeteria', 'model' => CafeteriaOrderItem::class, 'icon' => 'CL',
            'fields' => [
                'cafeteria_order_id' => ['type' => 'relation', 'model' => CafeteriaOrder::class, 'label' => 'order_no', 'required' => true],
                'cafeteria_item_id' => ['type' => 'relation', 'model' => CafeteriaItem::class, 'label' => 'name', 'required' => true],
                'quantity' => ['type' => 'number', 'required' => true],
                'unit_price' => ['type' => 'number'],
            ],
            'columns' => ['cafeteria_order_id', 'cafeteria_item_id', 'quantity', 'unit_price'],
        ],

        // ---------------- Laundry ----------------
        'laundry_orders' => [
            'name' => 'Laundry Orders', 'group' => 'Laundry', 'model' => LaundryOrder::class, 'icon' => 'LY',
            'auto' => ['order_no' => 'LND'],
            'fields' => [
                'customer_name' => ['type' => 'text', 'required' => true],
                'type' => $status(['uniform' => 'Staff Uniform', 'linen' => 'Bed Linen', 'patient_gown' => 'Patient Gown', 'curtain' => 'Curtain', 'other' => 'Other']),
                'items_description' => ['type' => 'textarea'],
                'weight_kg' => ['type' => 'number'],
                'price_per_kg' => ['type' => 'number'],
                'total' => ['type' => 'number'],
                'order_date' => ['type' => 'date', 'required' => true],
                'expected_date' => ['type' => 'date'],
                'status' => $status(['received' => 'Received', 'washing' => 'Washing', 'drying' => 'Drying', 'ready' => 'Ready', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled']),
            ],
            'columns' => ['order_no', 'customer_name', 'type', 'weight_kg', 'total', 'status'],
        ],

        // ---------------- Ambulance ----------------
        'ambulances' => [
            'name' => 'Ambulances', 'group' => 'Ambulance', 'model' => Ambulance::class, 'icon' => 'AM',
            'fields' => [
                'ambulance_no' => ['type' => 'text', 'required' => true],
                'driver_name' => ['type' => 'text'],
                'phone' => ['type' => 'text'],
                'status' => $status(['available' => 'Available', 'on_trip' => 'On Trip', 'maintenance' => 'Maintenance']),
            ],
            'columns' => ['ambulance_no', 'driver_name', 'phone', 'status'],
        ],

        'ambulance_trips' => [
            'name' => 'Ambulance Trips', 'group' => 'Ambulance', 'model' => AmbulanceTrip::class, 'icon' => 'AT',
            'auto' => ['trip_no' => 'TRP'],
            'fields' => [
                'ambulance_id' => ['type' => 'relation', 'model' => Ambulance::class, 'label' => 'ambulance_no', 'required' => true],
                'patient_name' => ['type' => 'text', 'required' => true],
                'from_location' => ['type' => 'text', 'required' => true],
                'to_location' => ['type' => 'text', 'required' => true],
                'purpose' => $status(['emergency' => 'Emergency', 'transfer' => 'Transfer', 'discharge' => 'Discharge', 'appointment' => 'Appointment Transport']),
                'fare' => ['type' => 'number'],
                'trip_date' => ['type' => 'date', 'required' => true],
                'status' => $status(['scheduled' => 'Scheduled', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled']),
            ],
            'columns' => ['trip_no', 'ambulance_id', 'patient_name', 'from_location', 'to_location', 'trip_date', 'status'],
        ],

        // ---------------- Certificates ----------------
        'birth_certificates' => [
            'name' => 'Birth Certificates', 'group' => 'Certificates', 'model' => BirthCertificate::class, 'icon' => 'BC',
            'auto' => ['certificate_no' => 'BRC'],
            'print_view' => 'certificates.birth',
            'fields' => [
                'baby_name' => ['type' => 'text', 'required' => true],
                'gender' => $gender + ['required' => true],
                'date_of_birth' => ['type' => 'date', 'required' => true],
                'time_of_birth' => ['type' => 'text'],
                'place_of_birth' => ['type' => 'text', 'required' => true],
                'weight_kg' => ['type' => 'number'],
                'mother_name' => ['type' => 'text', 'required' => true],
                'mother_age' => ['type' => 'number'],
                'father_name' => ['type' => 'text', 'required' => true],
                'father_age' => ['type' => 'number'],
                'address' => ['type' => 'textarea', 'required' => true],
                'registrar' => ['type' => 'text'],
                'issues_date' => ['type' => 'date'],
                'status' => $status(['draft' => 'Draft', 'issued' => 'Issued', 'cancelled' => 'Cancelled']),
            ],
            'columns' => ['certificate_no', 'baby_name', 'gender', 'date_of_birth', 'mother_name', 'status'],
        ],

        'death_certificates' => [
            'name' => 'Death Certificates', 'group' => 'Certificates', 'model' => DeathCertificate::class, 'icon' => 'DC',
            'auto' => ['certificate_no' => 'DEC'],
            'print_view' => 'certificates.death',
            'fields' => [
                'deceased_name' => ['type' => 'text', 'required' => true],
                'gender' => $gender + ['required' => true],
                'date_of_birth' => ['type' => 'date', 'required' => true],
                'date_of_death' => ['type' => 'date', 'required' => true],
                'time_of_death' => ['type' => 'text'],
                'place_of_death' => ['type' => 'text', 'required' => true],
                'cause_of_death' => ['type' => 'textarea', 'required' => true],
                'informant_name' => ['type' => 'text', 'required' => true],
                'informant_relation' => ['type' => 'text'],
                'address' => ['type' => 'textarea'],
                'registrar' => ['type' => 'text'],
                'issues_date' => ['type' => 'date'],
                'status' => $status(['draft' => 'Draft', 'issued' => 'Issued', 'cancelled' => 'Cancelled']),
            ],
            'columns' => ['certificate_no', 'deceased_name', 'gender', 'date_of_death', 'cause_of_death', 'status'],
        ],

        // ---------------- Family & Portal ----------------
        'family_members' => [
            'name' => 'Family Members', 'group' => 'Patients', 'model' => FamilyMember::class, 'icon' => 'FM',
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'name' => ['type' => 'text', 'required' => true],
                'uhid' => ['type' => 'text'],
                'age' => ['type' => 'number'],
                'sex' => $gender,
                'occupation' => ['type' => 'text'],
                'relation' => ['type' => 'text'],
            ],
            'columns' => ['patient_id', 'name', 'uhid', 'age', 'sex', 'relation'],
        ],

        'opd_tokens' => [
            'name' => 'OPD Tokens', 'group' => 'OPD', 'model' => OpdToken::class, 'icon' => 'TK',
            'auto' => ['token_no' => 'TOK'],
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name', 'required' => true],
                'department_id' => ['type' => 'relation', 'model' => Department::class, 'label' => 'name'],
                'date' => ['type' => 'date', 'required' => true],
                'status' => $status(['waiting' => 'Waiting', 'called' => 'Called', 'with_doctor' => 'With Doctor', 'done' => 'Done', 'no_show' => 'No Show']),
                'emergency' => ['type' => 'checkbox'],
            ],
            'columns' => ['token_no', 'patient_id', 'doctor_id', 'date', 'status', 'emergency'],
        ],

        'radiology_reports' => [
            'name' => 'Radiology', 'group' => 'Investigations', 'model' => RadiologyReport::class, 'icon' => 'RX',
            'auto' => ['report_no' => 'RAD'],
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name'],
                'modality' => $status(['xray' => 'X-Ray', 'usg' => 'Ultrasound', 'ct' => 'CT Scan', 'mri' => 'MRI', 'echo' => 'Echo', 'other' => 'Other']),
                'findings' => ['type' => 'textarea'],
                'impression' => ['type' => 'textarea'],
                'status' => $status(['pending' => 'Pending', 'ready' => 'Ready', 'verified' => 'Verified', 'delivered' => 'Delivered']),
                'report_date' => ['type' => 'date', 'required' => true],
            ],
            'columns' => ['report_no', 'patient_id', 'modality', 'status', 'report_date'],
        ],

        // ---------------- Pharmacy ----------------
        'medicines' => [
            'name' => 'Medicines', 'group' => 'Pharmacy', 'model' => Medicine::class, 'icon' => 'RX',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'generic_name' => ['type' => 'text'],
                'category' => $status(['general' => 'General', 'antibiotic' => 'Antibiotic', 'analgesic' => 'Analgesic', 'cardiac' => 'Cardiac', 'pediatric' => 'Pediatric', 'chronic' => 'Chronic', 'other' => 'Other']),
                'unit' => ['type' => 'text'],
                'price' => ['type' => 'number'],
                'cost_price' => ['type' => 'number'],
                'reorder_level' => ['type' => 'number'],
                'status' => $status(['active' => 'Active', 'inactive' => 'Inactive', 'discontinued' => 'Discontinued']),
            ],
            'columns' => ['name', 'generic_name', 'category', 'unit', 'price', 'reorder_level', 'status'],
        ],

        'medicine_batches' => [
            'name' => 'Stock Batches', 'group' => 'Pharmacy', 'model' => MedicineBatch::class, 'icon' => 'BT',
            'fields' => [
                'medicine_id' => ['type' => 'relation', 'model' => Medicine::class, 'label' => 'name', 'required' => true],
                'batch_no' => ['type' => 'text', 'required' => true],
                'expiry_date' => ['type' => 'date', 'required' => true],
                'qty' => ['type' => 'number'],
                'price' => ['type' => 'number'],
            ],
            'columns' => ['medicine_id', 'batch_no', 'expiry_date', 'qty', 'price'],
        ],

        'pharmacy_sales' => [
            'name' => 'Pharmacy Sales', 'group' => 'Pharmacy', 'model' => PharmacySale::class, 'icon' => 'PS',
            'auto' => ['sale_no' => 'RX'],
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name'],
                'customer_name' => ['type' => 'text'],
                'date' => ['type' => 'date', 'required' => true],
                'status' => $status(['completed' => 'Completed', 'returned' => 'Returned', 'cancelled' => 'Cancelled']),
                'payment_method' => $status(['cash' => 'Cash', 'card' => 'Card', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank Transfer']),
                'total' => ['type' => 'number'],
                'discount' => ['type' => 'number'],
            ],
            'columns' => ['sale_no', 'customer_name', 'patient_id', 'date', 'total', 'payment_method', 'status'],
        ],

        'pharmacy_sale_items' => [
            'name' => 'Sale Items', 'group' => 'Pharmacy', 'model' => PharmacySaleItem::class, 'icon' => 'SI',
            'fields' => [
                'pharmacy_sale_id' => ['type' => 'relation', 'model' => PharmacySale::class, 'label' => 'sale_no', 'required' => true],
                'medicine_id' => ['type' => 'relation', 'model' => Medicine::class, 'label' => 'name', 'required' => true],
                'qty' => ['type' => 'number'],
                'unit_price' => ['type' => 'number'],
                'amount' => ['type' => 'number'],
            ],
            'columns' => ['pharmacy_sale_id', 'medicine_id', 'qty', 'unit_price', 'amount'],
        ],

        'suppliers' => [
            'name' => 'Suppliers', 'group' => 'Pharmacy', 'model' => Supplier::class, 'icon' => 'SP',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'contact_person' => ['type' => 'text'],
                'phone' => ['type' => 'text'],
                'email' => ['type' => 'text'],
                'address' => ['type' => 'textarea'],
            ],
            'columns' => ['name', 'contact_person', 'phone', 'email'],
        ],

        'purchase_orders' => [
            'name' => 'Purchase Orders', 'group' => 'Pharmacy', 'model' => PurchaseOrder::class, 'icon' => 'PO',
            'auto' => ['po_no' => 'PO'],
            'fields' => [
                'supplier_id' => ['type' => 'relation', 'model' => Supplier::class, 'label' => 'name'],
                'date' => ['type' => 'date', 'required' => true],
                'status' => $status(['pending' => 'Pending', 'approved' => 'Approved', 'received' => 'Received', 'cancelled' => 'Cancelled']),
                'total' => ['type' => 'number'],
            ],
            'columns' => ['po_no', 'supplier_id', 'date', 'total', 'status'],
        ],

        'purchase_order_items' => [
            'name' => 'PO Items', 'group' => 'Pharmacy', 'model' => PurchaseOrderItem::class, 'icon' => 'PI',
            'fields' => [
                'purchase_order_id' => ['type' => 'relation', 'model' => PurchaseOrder::class, 'label' => 'po_no', 'required' => true],
                'medicine_id' => ['type' => 'relation', 'model' => Medicine::class, 'label' => 'name', 'required' => true],
                'qty' => ['type' => 'number'],
                'unit_cost' => ['type' => 'number'],
            ],
            'columns' => ['purchase_order_id', 'medicine_id', 'qty', 'unit_cost'],
        ],

        // ---------------- Blood Bank ----------------
        'blood_donors' => [
            'name' => 'Blood Donors', 'group' => 'Blood Bank', 'model' => BloodDonor::class, 'icon' => 'BD',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name'],
                'group' => $status(['A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-', 'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-']),
                'last_donation' => ['type' => 'date'],
                'next_eligible' => ['type' => 'date'],
                'phone' => ['type' => 'text'],
            ],
            'columns' => ['name', 'patient_id', 'group', 'last_donation', 'next_eligible', 'phone'],
        ],

        'blood_units' => [
            'name' => 'Blood Units', 'group' => 'Blood Bank', 'model' => BloodUnit::class, 'icon' => 'BU',
            'fields' => [
                'bag_id' => ['type' => 'text', 'required' => true],
                'group' => $status(['A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-', 'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-']),
                'collection_date' => ['type' => 'date', 'required' => true],
                'expiry_date' => ['type' => 'date', 'required' => true],
                'source' => $status(['donor' => 'Donor', 'external' => 'External', 'redirected' => 'Redirected']),
                'status' => $status(['available' => 'Available', 'reserved' => 'Reserved', 'used' => 'Used', 'discarded' => 'Discarded']),
                'donor_id' => ['type' => 'relation', 'model' => BloodDonor::class, 'label' => 'name'],
            ],
            'columns' => ['bag_id', 'group', 'collection_date', 'expiry_date', 'source', 'status'],
        ],

        'blood_requisitions' => [
            'name' => 'Blood Requisitions', 'group' => 'Blood Bank', 'model' => BloodRequisition::class, 'icon' => 'BR',
            'auto' => ['req_no' => 'BLOOD'],
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name'],
                'group' => $status(['A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-', 'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-']),
                'units' => ['type' => 'number'],
                'status' => $status(['pending' => 'Pending', 'crossmatched' => 'Crossmatched', 'issued' => 'Issued', 'cancelled' => 'Cancelled']),
                'req_date' => ['type' => 'date', 'required' => true],
            ],
            'columns' => ['req_no', 'patient_id', 'doctor_id', 'group', 'units', 'status', 'req_date'],
        ],

        // ---------------- OT ----------------
        'ot_rooms' => [
            'name' => 'OT Rooms', 'group' => 'OT', 'model' => OtRoom::class, 'icon' => 'OR',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'type' => $status(['general' => 'General', 'emergency' => 'Emergency', 'cardiac' => 'Cardiac', 'ortho' => 'Orthopedic', 'obstetric' => 'Obstetric']),
            ],
            'columns' => ['name', 'type'],
        ],

        'ot_surgeries' => [
            'name' => 'Surgeries', 'group' => 'OT', 'model' => OtSurgery::class, 'icon' => 'OT',
            'auto' => ['surgery_no' => 'SUR'],
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'surgeon_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name', 'required' => true],
                'anaesthetist_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name'],
                'ot_room_id' => ['type' => 'relation', 'model' => OtRoom::class, 'label' => 'name'],
                'scheduled_at' => ['type' => 'text'],
                'duration_mins' => ['type' => 'number'],
                'type' => $status(['elective' => 'Elective', 'emergency' => 'Emergency', 'day_case' => 'Day Case']),
                'status' => $status(['scheduled' => 'Scheduled', 'pre_op' => 'Pre-Op', 'in_ot' => 'In OT', 'post_op' => 'Post-Op', 'completed' => 'Completed', 'cancelled' => 'Cancelled']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['surgery_no', 'patient_id', 'surgeon_id', 'ot_room_id', 'scheduled_at', 'type', 'status'],
        ],

        // ---------------- Accounts ----------------
        'account_heads' => [
            'name' => 'Account Heads', 'group' => 'Accounts', 'model' => AccountHead::class, 'icon' => 'AH',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'type' => $status(['income' => 'Income', 'expense' => 'Expense', 'asset' => 'Asset']),
                'group' => ['type' => 'text'],
            ],
            'columns' => ['name', 'type', 'group'],
        ],

        'vouchers' => [
            'name' => 'Vouchers', 'group' => 'Accounts', 'model' => Voucher::class, 'icon' => 'V',
            'auto' => ['voucher_no' => 'VCH'],
            'fields' => [
                'type' => $status(['journal' => 'Journal', 'payment' => 'Payment', 'receipt' => 'Receipt', 'contra' => 'Contra']),
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name'],
                'date' => ['type' => 'date', 'required' => true],
                'reference' => ['type' => 'text'],
                'narration' => ['type' => 'textarea'],
                'status' => $status(['draft' => 'Draft', 'posted' => 'Posted', 'cancelled' => 'Cancelled']),
            ],
            'columns' => ['voucher_no', 'type', 'patient_id', 'date', 'reference', 'status'],
        ],

        'voucher_entries' => [
            'name' => 'Voucher Entries', 'group' => 'Accounts', 'model' => VoucherEntry::class, 'icon' => 'VE',
            'fields' => [
                'voucher_id' => ['type' => 'relation', 'model' => Voucher::class, 'label' => 'voucher_no', 'required' => true],
                'account_head_id' => ['type' => 'relation', 'model' => AccountHead::class, 'label' => 'name', 'required' => true],
                'debit' => ['type' => 'number'],
                'credit' => ['type' => 'number'],
                'narration' => ['type' => 'text'],
            ],
            'columns' => ['voucher_id', 'account_head_id', 'debit', 'credit', 'narration'],
        ],

        'invoice_payments' => [
            'name' => 'Invoice Payments', 'group' => 'Accounts', 'model' => InvoicePayment::class, 'icon' => 'IP',
            'fields' => [
                'invoice_id' => ['type' => 'relation', 'model' => Invoice::class, 'label' => 'invoice_no', 'required' => true],
                'amount' => ['type' => 'number', 'required' => true],
                'method' => $status(['cash' => 'Cash', 'card' => 'Card', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank Transfer']),
                'date' => ['type' => 'date', 'required' => true],
                'received_by' => ['type' => 'text'],
            ],
            'columns' => ['invoice_id', 'amount', 'method', 'date', 'received_by'],
        ],

        'guarantors' => [
            'name' => 'Guarantors / Companies', 'group' => 'Billing', 'model' => Guarantor::class, 'icon' => 'GU',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'company' => ['type' => 'text'],
                'phone' => ['type' => 'text'],
                'email' => ['type' => 'text'],
                'credit_limit' => ['type' => 'number'],
                'address' => ['type' => 'textarea'],
                'active' => ['type' => 'checkbox'],
            ],
            'columns' => ['name', 'company', 'phone', 'credit_limit', 'active'],
        ],

        'discount_types' => [
            'name' => 'Discount Types', 'group' => 'Billing', 'model' => DiscountType::class, 'icon' => 'DT',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'code' => ['type' => 'text', 'required' => true],
                'kind' => $status(['percent' => 'Percent', 'fixed' => 'Fixed Amount']),
                'value' => ['type' => 'number', 'required' => true],
                'requires_approval' => ['type' => 'checkbox'],
                'active' => ['type' => 'checkbox'],
            ],
            'columns' => ['name', 'code', 'kind', 'value', 'requires_approval', 'active'],
        ],

        'refunds' => [
            'name' => 'Refunds', 'group' => 'Billing', 'model' => Refund::class, 'icon' => 'RF',
            'auto' => ['refund_no' => 'REF'],
            'fields' => [
                'invoice_id' => ['type' => 'relation', 'model' => Invoice::class, 'label' => 'invoice_no', 'required' => true],
                'amount' => ['type' => 'number', 'required' => true],
                'reason' => ['type' => 'textarea', 'required' => true],
                'method' => $status(['cash' => 'Cash', 'card' => 'Card', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => 'Bank Transfer']),
                'status' => $status(['pending' => 'Pending', 'approved' => 'Approved', 'processed' => 'Processed', 'rejected' => 'Rejected']),
            ],
            'columns' => ['refund_no', 'invoice_id', 'amount', 'reason', 'status'],
        ],

        // ---------------- HRM extra ----------------
        'designations' => [
            'name' => 'Designations', 'group' => 'HRM', 'model' => Designation::class, 'icon' => 'DS',
            'fields' => [
                'hr_department_id' => ['type' => 'relation', 'model' => HrDepartment::class, 'label' => 'name', 'required' => true],
                'name' => ['type' => 'text', 'required' => true],
            ],
            'columns' => ['hr_department_id', 'name'],
        ],

        'shifts' => [
            'name' => 'Shifts', 'group' => 'HRM', 'model' => Shift::class, 'icon' => 'SH',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'start_time' => ['type' => 'text', 'required' => true],
                'end_time' => ['type' => 'text', 'required' => true],
                'late_tolerance' => ['type' => 'number'],
                'early_leave_tolerance' => ['type' => 'number'],
            ],
            'columns' => ['name', 'start_time', 'end_time', 'late_tolerance'],
        ],

        'employee_shifts' => [
            'name' => 'Shift Assignments', 'group' => 'HRM', 'model' => EmployeeShift::class, 'icon' => 'ES',
            'fields' => [
                'employee_id' => ['type' => 'relation', 'model' => Employee::class, 'label' => 'name', 'required' => true],
                'shift_id' => ['type' => 'relation', 'model' => Shift::class, 'label' => 'name', 'required' => true],
                'effective_from' => ['type' => 'date', 'required' => true],
            ],
            'columns' => ['employee_id', 'shift_id', 'effective_from'],
        ],

        'holidays' => [
            'name' => 'Holidays', 'group' => 'HRM', 'model' => Holiday::class, 'icon' => 'HD',
            'fields' => [
                'date' => ['type' => 'date', 'required' => true],
                'name' => ['type' => 'text', 'required' => true],
            ],
            'columns' => ['date', 'name'],
        ],

        'salary_structures' => [
            'name' => 'Salary Structures', 'group' => 'HRM', 'model' => SalaryStructure::class, 'icon' => 'SS',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'designation_id' => ['type' => 'relation', 'model' => Designation::class, 'label' => 'name'],
                'basic_salary' => ['type' => 'number'],
                'hra' => ['type' => 'number'],
                'medical_allowance' => ['type' => 'number'],
                'transport_allowance' => ['type' => 'number'],
                'food_allowance' => ['type' => 'number'],
                'night_allowance' => ['type' => 'number'],
                'other_allowance' => ['type' => 'number'],
                'pf_percent' => ['type' => 'number'],
                'tax_percent' => ['type' => 'number'],
            ],
            'columns' => ['name', 'designation_id', 'basic_salary', 'hra', 'transport_allowance'],
        ],

        'employee_loans' => [
            'name' => 'Loans & Advances', 'group' => 'HRM', 'model' => EmployeeLoan::class, 'icon' => 'LN',
            'fields' => [
                'employee_id' => ['type' => 'relation', 'model' => Employee::class, 'label' => 'name', 'required' => true],
                'type' => $status(['loan' => 'Loan', 'advance' => 'Advance Salary']),
                'amount' => ['type' => 'number', 'required' => true],
                'installments' => ['type' => 'number'],
                'installment_amount' => ['type' => 'number'],
                'status' => $status(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'completed' => 'Completed']),
                'approved_at' => ['type' => 'date'],
            ],
            'columns' => ['employee_id', 'type', 'amount', 'installments', 'installment_amount', 'status'],
        ],

        // ---------------- LIS machines ----------------
        'lab_machines' => [
            'name' => 'Lab Machines', 'group' => 'LIS', 'model' => LabMachine::class, 'icon' => 'LM',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'model' => ['type' => 'text'],
                'department' => ['type' => 'text'],
                'protocol' => $status(['hl7' => 'HL7 v2.x', 'astm' => 'ASTM E1394', 'tcp' => 'TCP/IP Socket', 'serial' => 'Serial COM']),
                'ip_address' => ['type' => 'text'],
                'port' => ['type' => 'number'],
                'baud_rate' => ['type' => 'number'],
                'enabled' => ['type' => 'checkbox'],
                'status' => $status(['online' => 'Online', 'offline' => 'Offline', 'error' => 'Error']),
                'last_sync_at' => ['type' => 'text'],
            ],
            'columns' => ['name', 'model', 'department', 'protocol', 'ip_address', 'status', 'enabled'],
        ],

        'analyzer_results' => [
            'name' => 'Analyzer Results', 'group' => 'LIS', 'model' => AnalyzerResult::class, 'icon' => 'AR',
            'fields' => [
                'machine_id' => ['type' => 'relation', 'model' => LabMachine::class, 'label' => 'name'],
                'lab_order_id' => ['type' => 'relation', 'model' => LabOrder::class, 'label' => 'order_no'],
                'lab_id' => ['type' => 'text'],
                'patient_name' => ['type' => 'text'],
                'parameter' => ['type' => 'text', 'required' => true],
                'result_value' => ['type' => 'text'],
                'unit' => ['type' => 'text'],
                'reference_range' => ['type' => 'text'],
                'flag' => $status(['normal' => 'Normal', 'high' => 'High', 'low' => 'Low', 'abnormal' => 'Abnormal']),
                'received_at' => ['type' => 'text'],
            ],
            'columns' => ['lab_id', 'patient_name', 'parameter', 'result_value', 'unit', 'flag', 'received_at'],
        ],

        'integration_logs' => [
            'name' => 'Integration Logs', 'group' => 'LIS', 'model' => IntegrationLog::class, 'icon' => 'IL',
            'fields' => [
                'machine_id' => ['type' => 'relation', 'model' => LabMachine::class, 'label' => 'name'],
                'direction' => $status(['outbound' => 'Outbound (HMS→Machine)', 'inbound' => 'Inbound (Machine→HMS)']),
                'lab_id' => ['type' => 'text'],
                'message' => ['type' => 'textarea', 'required' => true],
                'status' => $status(['ok' => 'OK', 'error' => 'Error', 'queued' => 'Queued']),
            ],
            'columns' => ['machine_id', 'direction', 'lab_id', 'status', 'created_at' => 'created_at'],
        ],

        'discharge_summaries' => [
            'name' => 'Discharge Summaries', 'group' => 'Certificates', 'model' => DischargeSummary::class, 'icon' => 'DS',
            'auto' => ['summary_no' => 'DSC'],
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'admission_id' => ['type' => 'relation', 'model' => Admission::class, 'label' => 'id'],
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name'],
                'admission_date' => ['type' => 'date'],
                'discharge_date' => ['type' => 'date'],
                'diagnosis' => ['type' => 'textarea'],
                'treatment_given' => ['type' => 'textarea'],
                'condition_on_discharge' => ['type' => 'textarea'],
                'advice' => ['type' => 'textarea'],
                'status' => $status(['draft' => 'Draft', 'issued' => 'Issued']),
            ],
            'columns' => ['summary_no', 'patient_id', 'doctor_id', 'admission_date', 'discharge_date', 'status'],
        ],

        'medical_certificates' => [
            'name' => 'Medical Certificates', 'group' => 'Certificates', 'model' => MedicalCertificate::class, 'icon' => 'MC',
            'auto' => ['certificate_no' => 'MED'],
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'doctor_id' => ['type' => 'relation', 'model' => Doctor::class, 'label' => 'name'],
                'purpose' => ['type' => 'text'],
                'issue_date' => ['type' => 'date'],
                'valid_until' => ['type' => 'date'],
                'notes' => ['type' => 'textarea'],
                'status' => $status(['issued' => 'Issued', 'expired' => 'Expired', 'cancelled' => 'Cancelled']),
            ],
            'columns' => ['certificate_no', 'patient_id', 'doctor_id', 'purpose', 'issue_date', 'status'],
        ],

        // ---------------- ZKTeco biometric (P15) ----------------
        'zk_devices' => [
            'name' => 'Biometric Devices', 'group' => 'HRM', 'model' => ZkDevice::class, 'icon' => 'ZK',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'model' => $status(['K40' => 'ZKTeco K40', 'ZK400' => 'ZKTeco ZK400', 'F18' => 'ZKTeco F18', 'SpeedFace-V5L' => 'SpeedFace-V5L', 'uFace202' => 'uFace 202', 'F22' => 'ZKTeco F22', 'other' => 'Other']),
                'ip_address' => ['type' => 'text', 'required' => true],
                'port' => ['type' => 'number'],
                'serial_no' => ['type' => 'text'],
                'location' => ['type' => 'text'],
                'poll_interval_minutes' => ['type' => 'number'],
                'simulator' => ['type' => 'checkbox'],
                'enabled' => ['type' => 'checkbox'],
                'status' => $status(['online' => 'Online', 'offline' => 'Offline', 'error' => 'Error']),
                'last_sync_at' => ['type' => 'text'],
                'last_punch_at' => ['type' => 'text'],
            ],
            'columns' => ['name', 'model', 'ip_address', 'port', 'location', 'poll_interval_minutes', 'status', 'enabled'],
        ],

        'attendance_raw_log' => [
            'name' => 'Raw Punch Log', 'group' => 'HRM', 'model' => AttendanceRawLog::class, 'icon' => 'RP',
            'fields' => [
                'device_id' => ['type' => 'relation', 'model' => ZkDevice::class, 'label' => 'name', 'required' => true],
                'employee_id' => ['type' => 'relation', 'model' => Employee::class, 'label' => 'name'],
                'zk_user_id' => ['type' => 'text'],
                'punch_time' => ['type' => 'text', 'required' => true],
                'punch_type' => $status(['in' => 'Check-In', 'out' => 'Check-Out', 'ot_in' => 'OT In', 'ot_out' => 'OT Out']),
                'verify_mode' => $status(['finger' => 'Fingerprint', 'face' => 'Face', 'card' => 'Card', 'pin' => 'PIN']),
                'synced_at' => ['type' => 'text'],
            ],
            'columns' => ['device_id', 'employee_id', 'zk_user_id', 'punch_time', 'punch_type', 'verify_mode', 'synced_at'],
        ],

        'zk_sync_logs' => [
            'name' => 'Device Sync Logs', 'group' => 'HRM', 'model' => ZkSyncLog::class, 'icon' => 'ZL',
            'fields' => [
                'device_id' => ['type' => 'relation', 'model' => ZkDevice::class, 'label' => 'name'],
                'event' => $status(['connect' => 'Connect', 'pull' => 'Data Pull', 'enroll' => 'Enroll', 'delete' => 'Delete', 'process' => 'Process', 'error' => 'Error', 'alert' => 'Alert']),
                'message' => ['type' => 'textarea', 'required' => true],
                'status' => $status(['ok' => 'OK', 'fail' => 'Failed']),
                'retry_count' => ['type' => 'number'],
            ],
            'columns' => ['device_id', 'event', 'message', 'status', 'retry_count', 'created_at' => 'created_at'],
        ],

        'sms_logs' => [
            'name' => 'SMS Log', 'group' => 'Notifications', 'model' => SmsLog::class, 'icon' => 'SMS',
            'fields' => [
                'recipient' => ['type' => 'text', 'required' => true],
                'message' => ['type' => 'textarea', 'required' => true],
                'status' => $status(['sent' => 'Sent', 'failed' => 'Failed', 'queued' => 'Queued']),
                'event' => ['type' => 'text'],
            ],
            'columns' => ['recipient', 'event', 'message', 'status'],
        ],

        // ---- Patient Portal (admin visibility) ----
        'portal_users' => [
            'name' => 'Portal Accounts', 'group' => 'Portal', 'model' => PortalUser::class, 'icon' => 'PU',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'email' => ['type' => 'text'],
                'phone' => ['type' => 'text'],
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'patient_no', 'required' => true],
                'last_login_at' => ['type' => 'text'],
            ],
            'columns' => ['name', 'email', 'phone', 'patient_id', 'last_login_at'],
        ],

        'portal_requests' => [
            'name' => 'Portal Requests', 'group' => 'Portal', 'model' => PortalRequest::class, 'icon' => 'PR',
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name', 'required' => true],
                'type' => $status(['refill' => 'Prescription Refill', 'message' => 'Message Doctor']),
                'subject' => ['type' => 'text'],
                'body' => ['type' => 'textarea', 'required' => true],
                'status' => $status(['new' => 'New', 'replied' => 'Replied', 'closed' => 'Closed']),
                'reply' => ['type' => 'textarea'],
            ],
            'columns' => ['patient_id', 'type', 'subject', 'status', 'created_at' => 'created_at'],
        ],

        'portal_notifications' => [
            'name' => 'Portal Notifications', 'group' => 'Portal', 'model' => PortalNotification::class, 'icon' => 'PN',
            'fields' => [
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name'],
                'type' => ['type' => 'text', 'required' => true],
                'title' => ['type' => 'text', 'required' => true],
                'body' => ['type' => 'textarea'],
                'link' => ['type' => 'text'],
            ],
            'columns' => ['patient_id', 'type', 'title', 'created_at' => 'created_at'],
        ],

        // ---------------- Extended modules (Arch-parity) ----------------
        'assets' => [
            'name' => 'Fixed Assets', 'group' => 'Facilities', 'model' => Asset::class, 'icon' => 'AS',
            'auto' => ['asset_no' => 'AST'],
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'category' => ['type' => 'text'],
                'brand' => ['type' => 'text'],
                'model' => ['type' => 'text'],
                'serial_no' => ['type' => 'text'],
                'purchase_date' => ['type' => 'date'],
                'purchase_cost' => ['type' => 'number'],
                'supplier' => ['type' => 'text'],
                'location' => ['type' => 'text'],
                'assigned_to' => ['type' => 'text'],
                'useful_life_years' => ['type' => 'number'],
                'status' => $status(['available' => 'Available', 'assigned' => 'Assigned', 'maintenance' => 'Maintenance', 'disposed' => 'Disposed', 'lost' => 'Lost']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['asset_no', 'name', 'category', 'location', 'assigned_to', 'status'],
        ],

        'asset_transactions' => [
            'name' => 'Asset Check In/Out', 'group' => 'Facilities', 'model' => AssetTransaction::class, 'icon' => 'AT',
            'fields' => [
                'asset_id' => ['type' => 'relation', 'model' => Asset::class, 'label' => 'asset_no', 'required' => true],
                'type' => $status(['check_in' => 'Check In', 'check_out' => 'Check Out', 'maintenance' => 'Maintenance', 'dispose' => 'Dispose']),
                'date' => ['type' => 'date', 'required' => true],
                'person' => ['type' => 'text'],
                'purpose' => ['type' => 'text'],
                'condition' => ['type' => 'text'],
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['asset_id', 'type', 'date', 'person', 'purpose'],
        ],

        'parties' => [
            'name' => 'Clients / Vendors / Shareholders', 'group' => 'Business', 'model' => Party::class, 'icon' => 'PTY',
            'auto' => ['party_no' => 'PRT'],
            'fields' => [
                'type' => $status(['client' => 'Client', 'vendor' => 'Vendor', 'shareholder' => 'Shareholder']),
                'name' => ['type' => 'text', 'required' => true],
                'contact_person' => ['type' => 'text'],
                'phone' => ['type' => 'text'],
                'email' => ['type' => 'text'],
                'address' => ['type' => 'textarea'],
                'company' => ['type' => 'text'],
                'balance' => ['type' => 'number'],
                'status' => $status(['active' => 'Active', 'inactive' => 'Inactive']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['party_no', 'type', 'name', 'contact_person', 'phone', 'company', 'balance'],
        ],

        'documents' => [
            'name' => 'Documents & Licenses', 'group' => 'Business', 'model' => Document::class, 'icon' => 'DOC',
            'auto' => ['doc_no' => 'DOC'],
            'fields' => [
                'type' => $status(['license' => 'License', 'document' => 'Document', 'certificate' => 'Certificate', 'contract' => 'Contract']),
                'title' => ['type' => 'text', 'required' => true],
                'number' => ['type' => 'text'],
                'department' => ['type' => 'text'],
                'issue_date' => ['type' => 'date'],
                'expiry_date' => ['type' => 'date'],
                'status' => $status(['active' => 'Active', 'expired' => 'Expired', 'archived' => 'Archived']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['doc_no', 'type', 'title', 'number', 'department', 'expiry_date', 'status'],
        ],

        'health_cards' => [
            'name' => 'Health Cards', 'group' => 'Marketing', 'model' => HealthCard::class, 'icon' => 'HC',
            'auto' => ['card_no' => 'HC'],
            'fields' => [
                'cardholder_name' => ['type' => 'text', 'required' => true],
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'patient_no'],
                'phone' => ['type' => 'text'],
                'package_name' => ['type' => 'text'],
                'valid_from' => ['type' => 'date'],
                'valid_to' => ['type' => 'date'],
                'discount_percent' => ['type' => 'number'],
                'consult_discount' => ['type' => 'number'],
                'status' => $status(['active' => 'Active', 'expired' => 'Expired', 'blocked' => 'Blocked']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['card_no', 'cardholder_name', 'package_name', 'valid_from', 'valid_to', 'discount_percent', 'status'],
        ],

        'referral_agents' => [
            'name' => 'PC / Referral Agents', 'group' => 'Marketing', 'model' => ReferralAgent::class, 'icon' => 'RA',
            'fields' => [
                'name' => ['type' => 'text', 'required' => true],
                'type' => $status(['agent' => 'Agent', 'doctor' => 'Doctor', 'corporate' => 'Corporate Client']),
                'contact_person' => ['type' => 'text'],
                'phone' => ['type' => 'text'],
                'email' => ['type' => 'text'],
                'commission_percent' => ['type' => 'number'],
                'status' => $status(['active' => 'Active', 'inactive' => 'Inactive']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['name', 'type', 'phone', 'commission_percent', 'status'],
        ],

        'referrals' => [
            'name' => 'Referrals / PC Records', 'group' => 'Marketing', 'model' => Referral::class, 'icon' => 'RF',
            'auto' => ['referral_no' => 'REF'],
            'fields' => [
                'agent_id' => ['type' => 'relation', 'model' => ReferralAgent::class, 'label' => 'name', 'required' => true],
                'patient_id' => ['type' => 'relation', 'model' => Patient::class, 'label' => 'full_name'],
                'service' => ['type' => 'text'],
                'date' => ['type' => 'date', 'required' => true],
                'amount' => ['type' => 'number'],
                'status' => $status(['pending' => 'Pending', 'converted' => 'Converted', 'paid' => 'Commission Paid', 'cancelled' => 'Cancelled']),
                'notes' => ['type' => 'textarea'],
            ],
            'columns' => ['referral_no', 'agent_id', 'patient_id', 'service', 'date', 'amount', 'status'],
        ],

        'office_tickets' => [
            'name' => 'Office Tickets', 'group' => 'Office', 'model' => OfficeTicket::class, 'icon' => 'TK',
            'auto' => ['ticket_no' => 'TKT'],
            'fields' => [
                'title' => ['type' => 'text', 'required' => true],
                'department' => ['type' => 'text'],
                'priority' => $status(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent']),
                'status' => $status(['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed']),
                'raised_by' => ['type' => 'text'],
                'assigned_to' => ['type' => 'text'],
                'description' => ['type' => 'textarea'],
            ],
            'columns' => ['ticket_no', 'title', 'department', 'priority', 'status', 'assigned_to'],
        ],

        'website_pages' => [
            'name' => 'Website Pages', 'group' => 'Website', 'model' => WebsitePage::class, 'icon' => 'WP',
            'fields' => [
                'title' => ['type' => 'text', 'required' => true],
                'slug' => ['type' => 'text', 'required' => true],
                'content' => ['type' => 'textarea'],
                'status' => $status(['draft' => 'Draft', 'published' => 'Published']),
            ],
            'columns' => ['title', 'slug', 'status', 'updated_at' => 'updated_at'],
        ],

        'website_posts' => [
            'name' => 'News & Blog', 'group' => 'Website', 'model' => WebsitePost::class, 'icon' => 'WB',
            'fields' => [
                'title' => ['type' => 'text', 'required' => true],
                'slug' => ['type' => 'text', 'required' => true],
                'type' => $status(['news' => 'News', 'blog' => 'Blog', 'event' => 'Event', 'gallery' => 'Gallery']),
                'excerpt' => ['type' => 'textarea'],
                'content' => ['type' => 'textarea'],
                'image' => ['type' => 'text'],
                'status' => $status(['draft' => 'Draft', 'published' => 'Published']),
                'published_at' => ['type' => 'date'],
            ],
            'columns' => ['title', 'type', 'status', 'published_at'],
        ],
    ],
];
