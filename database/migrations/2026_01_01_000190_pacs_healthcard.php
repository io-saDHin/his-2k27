<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PACS-lite: imaging studies + stored images/files
        Schema::create('pacs_studies', function (Blueprint $table) {
            $table->id();
            $table->string('study_no', 20)->unique();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->string('modality', 10); // CT|MRI|XR|US|MG|NM|PT
            $table->string('body_part', 80)->nullable();
            $table->string('description', 255)->nullable();
            $table->date('study_date');
            $table->string('performed_by', 120)->nullable();
            $table->string('status', 20)->default('stored'); // stored|reported|archived
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('pacs_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pacs_study_id')->constrained('pacs_studies')->cascadeOnDelete();
            $table->string('series_name', 120)->nullable();
            $table->unsignedInteger('instance_no')->default(1);
            $table->string('file_path');
            $table->string('mime', 60)->nullable();
            $table->string('original_name', 190)->nullable();
            $table->timestamps();
        });

        // Traceability: which health card discount was applied on an invoice
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('health_card_id')->nullable()->after('guarantor_id')->constrained('health_cards')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('health_card_id');
        });
        Schema::dropIfExists('pacs_images');
        Schema::dropIfExists('pacs_studies');
    }
};
