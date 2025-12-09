<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('booking_reference', 20);
            $table->integer('passenger_count');
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('commission_amount', 12, 2);
            $table->jsonb('fee_calculation')->default('{}');
            $table->string('status', 20)->default('pending'); // pending, collected, paid_out
            $table->timestamp('collected_at')->nullable();
            $table->timestamps();

            $table->index(['operator_id', 'status']);
            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_commissions');
    }
};
