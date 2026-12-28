<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Patient profile extensions (P02/P07)
        Schema::table('patients', function (Blueprint $table) {
            $table->string('religion')->nullable()->after('blood_group');
            $table->string('profession')->nullable()->after('religion');
            $table->string('contact_name')->nullable()->after('emergency_contact');
            $table->string('contact_number')->nullable()->after('contact_name');
            $table->string('family_no')->nullable();
            $table->string('house_no')->nullable();
            $table->string('photo')->nullable();
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('amount_received', 12, 2)->default(0)->after('total');
            $table->decimal('discount', 12, 2)->default(0)->after('tax');
        });

        Schema::create('family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('uhid')->nullable();
            $table->integer('age')->nullable();
            $table->string('sex')->nullable();
            $table->string('occupation')->nullable();
            $table->string('relation')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method')->default('cash');
            $table->date('date');
            $table->string('received_by')->nullable();
            $table->timestamps();
        });

        // Pharmacy (P03)
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('generic_name')->nullable();
            $table->string('category')->default('general');
            $table->string('unit')->default('strip');
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->integer('reorder_level')->default(10);
            $table->string('status')->default('active');
            $table->timestamps();
        });
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->string('batch_no');
            $table->date('expiry_date');
            $table->integer('qty')->default(0);
            $table->decimal('price', 10, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('pharmacy_sales', function (Blueprint $table) {
            $table->id();
            $table->string('sale_no')->unique();
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->date('date');
            $table->string('status')->default('completed');
            $table->string('payment_method')->default('cash');
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('pharmacy_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->integer('qty')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_no')->unique();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('status')->default('pending');
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->integer('qty')->default(1);
            $table->decimal('unit_cost', 10, 2)->default(0);
            $table->timestamps();
        });

        // Blood bank (P29)
        Schema::create('blood_donors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->string('group');
            $table->date('last_donation')->nullable();
            $table->date('next_eligible')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });
        Schema::create('blood_units', function (Blueprint $table) {
            $table->id();
            $table->string('bag_id')->unique();
            $table->string('group');
            $table->date('collection_date');
            $table->date('expiry_date');
            $table->string('source')->default('donor');
            $table->string('status')->default('available');
            $table->foreignId('donor_id')->nullable()->constrained('blood_donors')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('blood_requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('req_no')->unique();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('group');
            $table->integer('units')->default(1);
            $table->string('status')->default('pending');
            $table->date('req_date');
            $table->foreignId('issued_unit_id')->nullable()->constrained('blood_units')->nullOnDelete();
            $table->timestamps();
        });

        // OT (P28)
        Schema::create('ot_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('general');
            $table->timestamps();
        });
        Schema::create('ot_surgeries', function (Blueprint $table) {
            $table->id();
            $table->string('surgery_no')->unique();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('surgeon_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('anaesthetist_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('ot_room_id')->nullable()->constrained('ot_rooms')->nullOnDelete();
            $table->dateTime('scheduled_at')->nullable();
            $table->integer('duration_mins')->default(60);
            $table->string('type')->default('elective');
            $table->string('status')->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Accounts / vouchers (P05/P23)
        Schema::create('account_heads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('income'); // income | expense | asset
            $table->string('group')->nullable();
            $table->timestamps();
        });
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no')->unique();
            $table->string('type')->default('journal'); // journal|payment|receipt|contra
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('reference')->nullable();
            $table->text('narration')->nullable();
            $table->string('status')->default('posted');
            $table->timestamps();
        });
        Schema::create('voucher_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_head_id')->constrained('account_heads')->cascadeOnDelete();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->string('narration')->nullable();
            $table->timestamps();
        });

        // HRM extras (P13/P14/P18/P20)
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('start_time');
            $table->string('end_time');
            $table->integer('late_tolerance')->default(10);
            $table->integer('early_leave_tolerance')->default(10);
            $table->timestamps();
        });
        Schema::create('employee_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained()->cascadeOnDelete();
            $table->date('effective_from');
            $table->timestamps();
        });
        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_department_id')->constrained('hr_departments')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('salary_structures', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('designation_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('hra', 12, 2)->default(0);
            $table->decimal('medical_allowance', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->decimal('food_allowance', 12, 2)->default(0);
            $table->decimal('night_allowance', 12, 2)->default(0);
            $table->decimal('other_allowance', 12, 2)->default(0);
            $table->decimal('pf_percent', 5, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('employee_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('loan'); // loan|advance
            $table->decimal('amount', 12, 2);
            $table->integer('installments')->default(1);
            $table->decimal('installment_amount', 12, 2)->default(0);
            $table->string('status')->default('pending');
            $table->date('approved_at')->nullable();
            $table->timestamps();
        });

        // OPD tokens (P25)
        Schema::create('opd_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('token_no');
            $table->string('status')->default('waiting'); // waiting|called|with_doctor|done|no_show
            $table->boolean('emergency')->default(false);
            $table->timestamps();
        });

        // LIS machines & integration (P09/P10/P11/P16)
        Schema::create('lab_machines', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('model')->nullable();
            $table->string('department')->nullable();
            $table->string('protocol')->default('tcp'); // hl7|astm|tcp|serial
            $table->string('ip_address')->nullable();
            $table->integer('port')->default(5000);
            $table->integer('baud_rate')->nullable();
            $table->boolean('enabled')->default(true);
            $table->string('status')->default('offline');
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
        });
        Schema::create('analyzer_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->nullable()->constrained('lab_machines')->nullOnDelete();
            $table->foreignId('lab_order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('lab_id')->nullable();
            $table->string('patient_name')->nullable();
            $table->string('parameter');
            $table->string('result_value')->nullable();
            $table->string('unit')->nullable();
            $table->string('reference_range')->nullable();
            $table->string('flag')->default('normal'); // normal|high|low|abnormal
            $table->timestamp('received_at');
            $table->timestamps();
        });
        Schema::create('integration_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->nullable()->constrained('lab_machines')->nullOnDelete();
            $table->string('direction'); // outbound|inbound
            $table->string('lab_id')->nullable();
            $table->text('message');
            $table->string('status')->default('ok');
            $table->timestamps();
        });

        // Audit trail (P31)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('module');
            $table->string('action'); // create|update|delete
            $table->unsignedBigInteger('record_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip')->nullable();
            $table->timestamps();
        });

        // Notifications / SMS log (stub)
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->string('recipient');
            $table->text('message');
            $table->string('status')->default('sent');
            $table->string('event')->nullable();
            $table->timestamps();
        });

        // Radiology reports (P27)
        Schema::create('radiology_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_no')->unique();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('modality')->default('xray'); // xray|usg|ct|mri|echo
            $table->text('findings')->nullable();
            $table->text('impression')->nullable();
            $table->string('status')->default('pending'); // pending|ready|verified|delivered
            $table->date('report_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radiology_reports');
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('analyzer_results');
        Schema::dropIfExists('lab_machines');
        Schema::dropIfExists('opd_tokens');
        Schema::dropIfExists('employee_loans');
        Schema::dropIfExists('salary_structures');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('designations');
        Schema::dropIfExists('employee_shifts');
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('voucher_entries');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('account_heads');
        Schema::dropIfExists('ot_surgeries');
        Schema::dropIfExists('ot_rooms');
        Schema::dropIfExists('blood_requisitions');
        Schema::dropIfExists('blood_units');
        Schema::dropIfExists('blood_donors');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('pharmacy_sale_items');
        Schema::dropIfExists('pharmacy_sales');
        Schema::dropIfExists('medicine_batches');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('family_members');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['amount_received', 'discount']);
        });
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['religion', 'profession', 'contact_name', 'contact_number', 'family_no', 'house_no', 'photo']);
        });
    }
};
