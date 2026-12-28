<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->foreignId('opd_token_id')->nullable()->after('doctor_id')->constrained('opd_tokens')->nullOnDelete();
            $table->string('queue_status')->default('done')->after('opd_token_id'); // waiting|in_consultation|done
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedSmallInteger('consultation_minutes')->nullable();

            // SOAP / history
            $table->text('chief_complaint')->nullable();
            $table->text('complaint_tags')->nullable();
            $table->text('pmh')->nullable();          // past medical history
            $table->text('surgical_history')->nullable();
            $table->text('drug_allergy')->nullable();
            $table->text('family_history')->nullable();
            $table->text('social_history')->nullable();
            $table->text('pe_findings')->nullable();  // physical examination

            // diagnosis
            $table->text('provisional_diagnosis')->nullable();
            $table->text('final_diagnosis')->nullable();
            $table->string('icd10_code', 10)->nullable();
            $table->string('icd10_desc')->nullable();
            $table->text('advice')->nullable();
            $table->date('follow_up_date')->nullable();

            // structured vitals (JSON): bp_s,bp_d,pulse,temp,weight,height,bmi,spo2,sugar
            $table->text('vitals')->nullable();

            // referral
            $table->string('referral_to')->nullable();
            $table->string('referral_type')->nullable(); // specialist|ipd|other
        });

        Schema::table('lab_orders', function (Blueprint $table) {
            $table->foreignId('visit_id')->nullable()->after('doctor_id')->constrained('visits')->nullOnDelete();
        });

        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained('visits')->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
            $table->string('name');
            $table->string('dose')->nullable();        // e.g. "500mg"
            $table->string('frequency')->nullable();   // e.g. "1-0-1"
            $table->string('duration')->nullable();    // e.g. "5 days"
            $table->string('route')->nullable();       // PO/IV/IM/Topical
            $table->string('instruction')->nullable(); // e.g. "after food"
            $table->unsignedSmallInteger('qty')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('prescription_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('prescription_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('prescription_templates')->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('medicines')->nullOnDelete();
            $table->string('name');
            $table->string('dose')->nullable();
            $table->string('frequency')->nullable();
            $table->string('duration')->nullable();
            $table->string('route')->nullable();
            $table->string('instruction')->nullable();
            $table->unsignedSmallInteger('qty')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('lab_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visit_id');
        });
        Schema::dropIfExists('prescription_template_items');
        Schema::dropIfExists('prescription_templates');
        Schema::dropIfExists('prescription_items');
        Schema::table('visits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opd_token_id');
            foreach (['queue_status', 'started_at', 'ended_at', 'consultation_minutes',
                'chief_complaint', 'complaint_tags', 'pmh', 'surgical_history', 'drug_allergy',
                'family_history', 'social_history', 'pe_findings', 'provisional_diagnosis',
                'final_diagnosis', 'icd10_code', 'icd10_desc', 'advice', 'follow_up_date',
                'vitals', 'referral_to', 'referral_type'] as $col) {
                $table->dropColumn($col);
            }
        });
    }
};
