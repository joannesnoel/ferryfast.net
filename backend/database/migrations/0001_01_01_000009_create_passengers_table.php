<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('passenger_slot_id')->nullable()->constrained()->nullOnDelete();

            // Type & pricing
            $table->string('type', 10); // adult, child, infant
            $table->foreignId('accommodation_class_id')->constrained()->cascadeOnDelete();
            $table->decimal('fare_amount', 10, 2);

            // Personal info
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('gender', 10)->nullable();
            $table->date('birthdate')->nullable();
            $table->integer('age_at_travel')->nullable();
            $table->string('nationality', 100)->nullable();

            // ID verification
            $table->string('id_type', 50)->nullable();
            $table->string('id_number', 100)->nullable();
            $table->string('id_document_path', 500)->nullable();
            $table->timestamp('id_verified_at')->nullable();
            $table->foreignId('id_verified_by')->nullable()->constrained('users')->nullOnDelete();

            // Check-in
            $table->string('boarding_status', 20)->default('pending');
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();

            // Special needs
            $table->text('special_requests')->nullable();
            $table->boolean('requires_assistance')->default(false);

            $table->timestamps();

            $table->index('booking_id');
            $table->index(['booking_id', 'boarding_status']);
        });

        // Add foreign key to passenger_slots after passengers table exists
        Schema::table('passenger_slots', function (Blueprint $table) {
            $table->foreign('passenger_id')->references('id')->on('passengers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('passenger_slots', function (Blueprint $table) {
            $table->dropForeign(['passenger_id']);
        });
        
        Schema::dropIfExists('passengers');
    }
};
