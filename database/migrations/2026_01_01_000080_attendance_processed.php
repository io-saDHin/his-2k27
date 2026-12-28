<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Processed attendance summaries produced by the ZKTeco bridge (P16)
        Schema::create('attendance_processed', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained('zk_devices')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('zk_user_id')->nullable();
            $table->date('work_date');
            $table->string('check_in')->nullable();
            $table->string('check_out')->nullable();
            $table->decimal('working_hours', 5, 2)->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->decimal('overtime_hours', 5, 2)->default(0);
            $table->string('status')->default('present'); // present | late | early_leave | overtime | absent
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date'], 'processed_emp_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_processed');
    }
};
