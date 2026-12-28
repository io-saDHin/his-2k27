<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ot_surgeries', function (Blueprint $table) {
            $table->string('diagnosis')->nullable()->after('notes');
            $table->string('procedure')->nullable()->after('diagnosis');
            $table->string('priority')->default('elective')->after('type');
            $table->string('anaesthesia_type')->nullable()->after('priority');
            $table->timestamp('actual_start')->nullable()->after('scheduled_at');
            $table->timestamp('actual_end')->nullable()->after('actual_start');
            $table->unsignedInteger('blood_loss_ml')->nullable()->after('actual_end');
            $table->text('complications')->nullable()->after('blood_loss_ml');
            $table->text('post_op_notes')->nullable()->after('complications');
        });

        Schema::create('ot_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ot_surgery_id')->constrained('ot_surgeries')->cascadeOnDelete();
            $table->string('category')->default('pre_op');
            $table->string('label');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_done')->default(false);
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ot_anesthesia_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ot_surgery_id')->constrained('ot_surgeries')->cascadeOnDelete();
            $table->timestamp('recorded_at');
            $table->string('phase')->default('maintenance');
            $table->unsignedSmallInteger('hr')->nullable();
            $table->unsignedSmallInteger('sbp')->nullable();
            $table->unsignedSmallInteger('dbp')->nullable();
            $table->decimal('spo2', 5, 2)->nullable();
            $table->unsignedSmallInteger('rr')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->decimal('etco2', 5, 2)->nullable();
            $table->decimal('fio2', 5, 2)->nullable();
            $table->string('agent')->nullable();
            $table->string('dose')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ot_vitals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ot_surgery_id')->constrained('ot_surgeries')->cascadeOnDelete();
            $table->timestamp('recorded_at');
            $table->unsignedSmallInteger('hr')->nullable();
            $table->unsignedSmallInteger('sbp')->nullable();
            $table->unsignedSmallInteger('dbp')->nullable();
            $table->decimal('spo2', 5, 2)->nullable();
            $table->unsignedSmallInteger('rr')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->decimal('etco2', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ot_vitals');
        Schema::dropIfExists('ot_anesthesia_records');
        Schema::dropIfExists('ot_checklist_items');
        Schema::table('ot_surgeries', function (Blueprint $table) {
            $table->dropColumn([
                'diagnosis', 'procedure', 'priority', 'anaesthesia_type',
                'actual_start', 'actual_end', 'blood_loss_ml',
                'complications', 'post_op_notes',
            ]);
        });
    }
};
