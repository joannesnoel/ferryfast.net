<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accommodation_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 50);
            $table->text('description')->nullable();
            $table->jsonb('amenities')->default('[]');
            $table->decimal('default_price', 10, 2)->nullable();
            $table->string('color_code', 7)->nullable();
            $table->string('icon', 50)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['operator_id', 'code']);
            $table->index(['operator_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accommodation_classes');
    }
};
