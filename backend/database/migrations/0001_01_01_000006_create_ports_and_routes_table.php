<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 20);
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('country', 100)->default('Philippines');
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->string('timezone', 50)->default('Asia/Manila');
            $table->jsonb('facilities')->default('[]');
            $table->jsonb('contact_info')->default('{}');
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['operator_id', 'code']);
            $table->index(['operator_id', 'status']);
        });

        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('origin_port_id')->constrained('ports')->cascadeOnDelete();
            $table->foreignId('destination_port_id')->constrained('ports')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('code', 50)->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->integer('base_duration_minutes')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['operator_id', 'origin_port_id', 'destination_port_id']);
            $table->index(['operator_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routes');
        Schema::dropIfExists('ports');
    }
};
