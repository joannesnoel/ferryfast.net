<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Platform-wide settings
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->jsonb('value');
            $table->timestamps();
        });

        // Per-operator fee configuration
        Schema::create('operator_fee_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('fee_type', 20); // percentage, fixed, hybrid
            $table->decimal('percentage_rate', 5, 2)->nullable();
            $table->decimal('fixed_fee', 10, 2)->nullable();
            $table->string('currency', 3)->default('PHP');
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operator_fee_configs');
        Schema::dropIfExists('platform_settings');
    }
};
