<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafeteria_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('food');
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('available')->default(true);
            $table->timestamps();
        });

        Schema::create('cafeteria_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no')->unique();
            $table->string('customer_name');
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->date('order_date');
            $table->string('status')->default('pending');
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('cafeteria_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafeteria_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cafeteria_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('laundry_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no')->unique();
            $table->string('customer_name');
            $table->string('type')->default('linen');
            $table->text('items_description')->nullable();
            $table->decimal('weight_kg', 10, 2)->default(0);
            $table->decimal('price_per_kg', 10, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $table->string('status')->default('received');
            $table->timestamps();
        });

        Schema::create('ambulances', function (Blueprint $table) {
            $table->id();
            $table->string('ambulance_no')->unique();
            $table->string('driver_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('status')->default('available');
            $table->timestamps();
        });

        Schema::create('ambulance_trips', function (Blueprint $table) {
            $table->id();
            $table->string('trip_no')->unique();
            $table->foreignId('ambulance_id')->constrained()->cascadeOnDelete();
            $table->string('patient_name');
            $table->string('from_location');
            $table->string('to_location');
            $table->string('purpose')->default('emergency');
            $table->decimal('fare', 10, 2)->default(0);
            $table->date('trip_date');
            $table->string('status')->default('scheduled');
            $table->timestamps();
        });

        Schema::create('birth_certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_no')->unique();
            $table->string('baby_name');
            $table->string('gender');
            $table->date('date_of_birth');
            $table->string('time_of_birth')->nullable();
            $table->string('place_of_birth');
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->string('mother_name');
            $table->integer('mother_age')->nullable();
            $table->string('father_name');
            $table->integer('father_age')->nullable();
            $table->text('address');
            $table->string('registrar')->nullable();
            $table->date('issues_date')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        Schema::create('death_certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_no')->unique();
            $table->string('deceased_name');
            $table->string('gender');
            $table->date('date_of_birth');
            $table->date('date_of_death');
            $table->string('time_of_death')->nullable();
            $table->string('place_of_death');
            $table->text('cause_of_death');
            $table->string('informant_name');
            $table->string('informant_relation')->nullable();
            $table->text('address')->nullable();
            $table->string('registrar')->nullable();
            $table->date('issues_date')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('death_certificates');
        Schema::dropIfExists('birth_certificates');
        Schema::dropIfExists('ambulance_trips');
        Schema::dropIfExists('ambulances');
        Schema::dropIfExists('laundry_orders');
        Schema::dropIfExists('cafeteria_order_items');
        Schema::dropIfExists('cafeteria_orders');
        Schema::dropIfExists('cafeteria_items');
    }
};
