<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->date('departure_date');
            $table->time('departure_time');
            $table->time('arrival_time');
            $table->string('status', 20)->default('scheduled');
            $table->timestamp('booking_open_until')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'departure_date', 'status']);
            $table->index(['operator_id', 'route_id', 'departure_date']);
        });

        Schema::create('schedule_accommodations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vessel_accommodation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accommodation_class_id')->constrained()->cascadeOnDelete();
            $table->decimal('adult_price', 10, 2);
            $table->decimal('child_price', 10, 2)->nullable(); // Defaults to 50% of adult if null
            $table->decimal('infant_price', 10, 2)->default(0); // Free by default
            $table->integer('available_slots');
            $table->integer('total_slots');
            $table->integer('total_capacity');
            $table->string('status', 20)->default('available');
            $table->timestamps();

            $table->unique(['schedule_id', 'vessel_accommodation_id']);
            $table->index(['schedule_id', 'status']);
        });

        Schema::create('passenger_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_accommodation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('passenger_id')->nullable();
            $table->string('slot_number', 20)->nullable();
            $table->string('status', 20)->default('available');
            $table->string('reserved_session_id', 100)->nullable();
            $table->timestamp('reserved_until')->nullable();
            $table->timestamps();

            $table->index(['schedule_accommodation_id', 'status']);
            $table->index(['reserved_session_id', 'reserved_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passenger_slots');
        Schema::dropIfExists('schedule_accommodations');
        Schema::dropIfExists('schedules');
    }
};
