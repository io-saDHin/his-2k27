<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->unique()->constrained('doctors')->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->string('password')->nullable();
            $table->string('device_token')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('doctor_portal_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_user_id')->nullable()->constrained('doctor_users')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->string('phone');
            $table->string('code_hash');
            $table->string('purpose', 20)->default('login');
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();
        });

        Schema::create('doctor_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->string('type', 20)->default('leave'); // leave | schedule_change
            $table->date('from_date');
            $table->date('to_date');
            $table->json('proposed')->nullable(); // schedule_change payload: day_of_week,start_time,end_time,room
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });

        Schema::create('doctor_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('link')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('staff_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('type', 40);
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('link')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('roster_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_schedule_id')->constrained('doctor_schedules')->cascadeOnDelete();
            $table->foreignId('conflicting_schedule_id')->nullable()->constrained('doctor_schedules')->nullOnDelete();
            $table->string('conflict_type', 30); // double_booking | room_conflict | leave_conflict
            $table->string('message');
            $table->string('suggestion')->nullable();
            $table->boolean('resolved')->default(false);
            $table->timestamps();
        });

        Schema::table('doctor_schedules', function (Blueprint $table) {
            $table->foreignId('substitute_doctor_id')->nullable()->after('room')->constrained('doctors')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('doctor_schedules', function (Blueprint $table) {
            $table->dropConstrainedForeignId('substitute_doctor_id');
        });
        Schema::dropIfExists('roster_conflicts');
        Schema::dropIfExists('staff_notifications');
        Schema::dropIfExists('doctor_notifications');
        Schema::dropIfExists('doctor_leave_requests');
        Schema::dropIfExists('doctor_portal_otps');
        Schema::dropIfExists('doctor_users');
    }
};
