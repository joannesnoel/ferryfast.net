<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->string('type', 50)->nullable(); // ferry, fastcraft, roro
            $table->text('description')->nullable();
            $table->integer('total_capacity')->default(0);
            $table->jsonb('amenities')->default('[]');
            $table->jsonb('images')->default('[]');
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['operator_id', 'code']);
            $table->index(['operator_id', 'status']);
        });

        Schema::create('vessel_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 50);
            $table->integer('deck_level')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['vessel_id', 'code']);
        });

        Schema::create('vessel_accommodations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accommodation_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vessel_section_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('capacity');
            $table->decimal('default_price', 10, 2)->nullable();
            $table->boolean('has_seat_numbers')->default(false);
            $table->string('seat_prefix', 10)->nullable();
            $table->timestamps();

            $table->unique(['vessel_id', 'accommodation_class_id', 'vessel_section_id'], 'vessel_accommodation_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessel_accommodations');
        Schema::dropIfExists('vessel_sections');
        Schema::dropIfExists('vessels');
    }
};
