<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ZKTeco biometric devices (P15)
        Schema::create('zk_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('model')->nullable();
            $table->string('ip_address')->nullable();
            $table->unsignedInteger('port')->default(4370);
            $table->string('serial_no')->nullable();
            $table->string('location')->nullable();
            $table->unsignedTinyInteger('poll_interval_minutes')->default(5);
            $table->boolean('enabled')->default(true);
            $table->boolean('simulator')->default(false);
            $table->string('status')->default('offline'); // online | offline | error
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamp('last_punch_at')->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamps();
        });

        // Raw punch logs pulled from devices
        Schema::create('attendance_raw_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('zk_devices')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('zk_user_id')->nullable();
            $table->dateTime('punch_time');
            $table->string('punch_type')->default('in'); // in | out | ot_in | ot_out
            $table->string('verify_mode')->default('finger'); // finger | face | card | pin
            $table->timestamp('synced_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['device_id', 'zk_user_id', 'punch_time'], 'raw_punch_dedup');
            $table->index(['employee_id', 'punch_time']);
        });

        // Device connection / sync audit & alerts
        Schema::create('zk_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained('zk_devices')->nullOnDelete();
            $table->string('event'); // connect | pull | enroll | delete | process | error | alert
            $table->string('message');
            $table->string('status')->default('ok'); // ok | fail
            $table->unsignedInteger('retry_count')->default(0);
            $table->timestamps();
        });

        // Employee ↔ device user mapping + computed attendance fields
        Schema::table('employees', function (Blueprint $table) {
            $table->string('zk_user_id')->nullable()->after('phone');
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('source')->default('manual')->after('status'); // manual | zkteco
            $table->decimal('working_hours', 5, 2)->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->decimal('overtime_hours', 5, 2)->default(0);
            $table->boolean('processed')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['source', 'working_hours', 'late_minutes', 'overtime_hours', 'processed']);
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('zk_user_id');
        });
        Schema::dropIfExists('zk_sync_logs');
        Schema::dropIfExists('attendance_raw_log');
        Schema::dropIfExists('zk_devices');
    }
};
