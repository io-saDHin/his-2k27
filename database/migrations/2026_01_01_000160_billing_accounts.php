<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guarantors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->decimal('credit_limit', 12, 2)->nullable();
            $table->text('address')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('discount_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 30)->unique();
            $table->string('kind', 10)->default('percent'); // percent | fixed
            $table->decimal('value', 10, 2)->default(0);
            $table->boolean('requires_approval')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->string('counter')->default('Main');
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('expected_closing', 12, 2)->nullable();
            $table->decimal('actual_closing', 12, 2)->nullable();
            $table->decimal('variance', 12, 2)->nullable();
            $table->string('status', 10)->default('open'); // open | closed
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->string('refund_no')->unique();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('invoice_payment_id')->nullable()->constrained('invoice_payments')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('reason');
            $table->string('method', 20)->default('cash');
            $table->string('status', 15)->default('pending'); // pending | approved | processed | rejected
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('service_type', 30)->default('general')->after('invoice_no');
            $table->foreignId('doctor_id')->nullable()->after('patient_id')->constrained('doctors')->nullOnDelete();
            $table->foreignId('guarantor_id')->nullable()->after('admission_id')->constrained('guarantors')->nullOnDelete();
            $table->foreignId('discount_type_id')->nullable()->after('discount')->constrained('discount_types')->nullOnDelete();
            $table->string('discount_status', 15)->default('none')->after('discount_type_id'); // none | pending | approved | rejected
            $table->foreignId('approved_by')->nullable()->after('discount_status')->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable()->after('date');
            $table->string('counter')->nullable()->after('notes');
            $table->foreignId('created_by')->nullable()->after('counter')->constrained('users')->nullOnDelete();
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->decimal('discount', 12, 2)->default(0)->after('unit_price');
            $table->decimal('tax', 12, 2)->default(0)->after('discount');
        });

        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->foreignId('cash_register_id')->nullable()->after('invoice_id')->constrained('cash_registers')->nullOnDelete();
            $table->string('reference')->nullable()->after('method');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_payments', fn (Blueprint $t) => $t->dropConstrainedForeignId('cash_register_id')->dropColumn('reference'));
        Schema::table('invoice_items', fn (Blueprint $t) => $t->dropColumn(['discount', 'tax']));
        Schema::table('invoices', function (Blueprint $t) {
            $t->dropConstrainedForeignId(['doctor_id', 'guarantor_id', 'discount_type_id', 'approved_by', 'created_by']);
            $t->dropColumn(['service_type', 'discount_status', 'due_date', 'counter']);
        });
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('cash_registers');
        Schema::dropIfExists('discount_types');
        Schema::dropIfExists('guarantors');
    }
};
