<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Foreign patient support (Foreign Medical module)
        Schema::table('patients', function (Blueprint $table) {
            $table->boolean('is_foreign')->default(false)->after('status');
            $table->string('country', 80)->nullable()->after('is_foreign');
            $table->string('passport_no', 40)->nullable()->after('country');
        });

        // Asset & Inventory
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_no', 20)->unique();
            $table->string('name');
            $table->string('category', 60)->nullable();
            $table->string('brand', 80)->nullable();
            $table->string('model', 80)->nullable();
            $table->string('serial_no', 80)->nullable();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_cost', 12, 2)->nullable();
            $table->string('supplier', 120)->nullable();
            $table->string('location', 120)->nullable();
            $table->string('assigned_to', 120)->nullable();
            $table->unsignedSmallInteger('useful_life_years')->nullable();
            $table->string('status', 30)->default('available'); // available|assigned|maintenance|disposed|lost
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('type', 20); // check_in|check_out|maintenance|dispose
            $table->date('date');
            $table->string('person', 120)->nullable();
            $table->string('purpose', 190)->nullable();
            $table->string('condition', 60)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Client / Vendor / Shareholder parties
        Schema::create('parties', function (Blueprint $table) {
            $table->id();
            $table->string('party_no', 20)->unique();
            $table->string('type', 20); // client|vendor|shareholder
            $table->string('name');
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->text('address')->nullable();
            $table->string('company', 160)->nullable();
            $table->decimal('balance', 12, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Document & License management
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('doc_no', 20)->unique();
            $table->string('type', 20)->default('document'); // license|document|certificate|contract
            $table->string('title');
            $table->string('number', 80)->nullable();
            $table->string('department', 80)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('status', 20)->default('active'); // active|expired|archived
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Health cards / membership
        Schema::create('health_cards', function (Blueprint $table) {
            $table->id();
            $table->string('card_no', 20)->unique();
            $table->string('cardholder_name');
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('phone', 30)->nullable();
            $table->string('package_name', 120)->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('consult_discount', 12, 2)->nullable();
            $table->string('status', 20)->default('active'); // active|expired|blocked
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Marketing: agents + referrals (PC management)
        Schema::create('referral_agents', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 30)->default('agent'); // agent|doctor|corporate
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->decimal('commission_percent', 5, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->string('referral_no', 20)->unique();
            $table->foreignId('agent_id')->constrained('referral_agents')->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('service', 120)->nullable();
            $table->date('date');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status', 20)->default('pending'); // pending|converted|paid|cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Office management — internal tickets/issues
        Schema::create('office_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 20)->unique();
            $table->string('title');
            $table->string('department', 80)->nullable();
            $table->string('priority', 20)->default('normal'); // low|normal|high|urgent
            $table->string('status', 20)->default('open'); // open|in_progress|resolved|closed
            $table->string('raised_by', 120)->nullable();
            $table->string('assigned_to', 120)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Dynamic website — pages + posts/news
        Schema::create('website_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('content')->nullable();
            $table->string('status', 20)->default('draft'); // draft|published
            $table->timestamps();
        });

        Schema::create('website_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('type', 20)->default('news'); // news|blog|event|gallery
            $table->string('excerpt', 500)->nullable();
            $table->longText('content')->nullable();
            $table->string('image', 255)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_posts');
        Schema::dropIfExists('website_pages');
        Schema::dropIfExists('office_tickets');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('referral_agents');
        Schema::dropIfExists('health_cards');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('parties');
        Schema::dropIfExists('asset_transactions');
        Schema::dropIfExists('assets');
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['is_foreign', 'country', 'passport_no']);
        });
    }
};
