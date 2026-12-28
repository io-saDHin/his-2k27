<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Receipt numbers on payments (Money Receipt No for public lookup)
        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->string('receipt_no', 20)->nullable()->after('id');
        });
        // Backfill RCP-#### for existing payments
        $i = 1;
        foreach (DB::table('invoice_payments')->orderBy('id')->get() as $p) {
            DB::table('invoice_payments')->where('id', $p->id)->update(['receipt_no' => sprintf('RCP-%04d', $i++)]);
        }
        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->string('receipt_no', 20)->nullable(false)->unique()->change();
        });

        // Configurable status definitions (workflow per service type)
        Schema::create('service_status_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('color', 20)->default('#64748b');
            $table->json('applies_to')->nullable(); // null = all services; else [lab_order, invoice, ...]
            $table->boolean('is_exception')->default(false); // hold/reject/cancel states
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // Status event history — polymorphic across lab_orders, invoices, visits, admissions
        Schema::create('service_status_events', function (Blueprint $table) {
            $table->id();
            $table->morphs('trackable'); // trackable_type, trackable_id
            $table->string('status_code', 40);
            $table->string('status_name');
            $table->text('remarks')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('department', 60)->nullable();
            $table->timestamps();
            $table->index(['status_code', 'created_at']);
        });

        // OTP verification before exposing reports
        Schema::create('tracking_otps', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 30);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        // Short-lived secure report tokens (issued after OTP verify)
        Schema::create('tracking_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 80)->unique();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('lab_order_id')->constrained('lab_orders')->cascadeOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        // Seed the suggested lab workflow (idempotent)
        $defs = [
            ['order_received', 'Order Received', 'Test order received by laboratory', 1, '#2563eb', false],
            ['payment_confirmed', 'Payment Confirmed', 'Charges for the service are paid', 2, '#0891b2', false],
            ['sample_collection_pending', 'Sample Collection Pending', 'Waiting for sample collection', 3, '#d97706', false],
            ['sample_collected', 'Sample Collected', 'Sample collected from patient', 4, '#65a30d', false],
            ['sample_received_in_lab', 'Received in Laboratory', 'Sample received and logged in LIS', 5, '#7c3aed', false],
            ['processing', 'Processing', 'Analysis running on analyzer / manual', 6, '#9333ea', false],
            ['under_verification', 'Under Verification', 'Results being verified by technician/pathologist', 7, '#c026d3', false],
            ['report_ready', 'Report Ready', 'Final report approved and available', 8, '#16a34a', false],
            ['report_delivered', 'Report Delivered', 'Report handed over / downloaded', 9, '#15803d', false],
            ['on_hold', 'On Hold', 'Service temporarily paused', 90, '#d97706', true],
            ['rejected_sample', 'Rejected Sample', 'Sample rejected — recollection needed', 91, '#dc2626', true],
            ['recollection_required', 'Recollection Required', 'New sample must be collected', 92, '#ea580c', true],
            ['cancelled', 'Cancelled', 'Order cancelled', 99, '#6b7280', true],
        ];
        foreach ($defs as [$code, $name, $desc, $sort, $color, $exc]) {
            DB::table('service_status_definitions')->updateOrInsert(
                ['code' => $code],
                ['name' => $name, 'description' => $desc, 'sort_order' => $sort, 'color' => $color,
                    'applies_to' => json_encode(['lab_order']), 'is_exception' => $exc, 'active' => true,
                    'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_tokens');
        Schema::dropIfExists('tracking_otps');
        Schema::dropIfExists('service_status_events');
        Schema::dropIfExists('service_status_definitions');
        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->dropUnique(['receipt_no']);
            $table->dropColumn('receipt_no');
        });
    }
};
