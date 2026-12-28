<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Telehealth / virtual consult sessions
        Schema::create('telehealth_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_no', 20)->unique();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->dateTime('scheduled_at');
            $table->unsignedSmallInteger('duration_mins')->default(15);
            $table->string('type')->default('video'); // video|phone|follow_up
            $table->string('status')->default('scheduled'); // scheduled|in_progress|completed|cancelled|no_show
            $table->string('reason')->nullable();
            $table->string('meeting_url')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        // Cafeteria inventory + order typing
        Schema::table('cafeteria_items', function (Blueprint $table) {
            $table->integer('stock_qty')->nullable()->after('available');
            $table->integer('low_stock_threshold')->default(5)->after('stock_qty');
        });
        Schema::table('cafeteria_orders', function (Blueprint $table) {
            $table->string('customer_type')->default('customer')->after('patient_id'); // customer|staff|patient
            $table->string('dietary_notes')->nullable()->after('notes');
        });

        // Facilities: preventive maintenance & calibration schedules
        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('title');
            $table->string('type')->default('preventive'); // preventive|calibration|inspection
            $table->unsignedSmallInteger('frequency_days')->nullable();
            $table->date('last_done')->nullable();
            $table->date('next_due')->nullable();
            $table->string('status')->default('active'); // active|completed|cancelled
            $table->string('assigned_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Housekeeping sanitation logs / work orders
        Schema::create('sanitation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('area');
            $table->string('task_type')->default('cleaning'); // cleaning|disinfection|waste|pest_control|other
            $table->date('scheduled_date');
            $table->string('shift')->nullable(); // morning|evening|night
            $table->string('status')->default('scheduled'); // scheduled|in_progress|done|missed
            $table->string('assigned_to')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanitation_logs');
        Schema::dropIfExists('maintenance_schedules');
        Schema::table('cafeteria_orders', function (Blueprint $table) {
            $table->dropColumn(['customer_type', 'dietary_notes']);
        });
        Schema::table('cafeteria_items', function (Blueprint $table) {
            $table->dropColumn(['stock_qty', 'low_stock_threshold']);
        });
        Schema::dropIfExists('telehealth_sessions');
    }
};
