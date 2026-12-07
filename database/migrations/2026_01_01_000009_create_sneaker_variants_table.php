<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sneaker_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sneaker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('color_id')->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->constrained()->restrictOnDelete();
            $table->string('sku', 64)->unique();
            $table->decimal('price_override', 12, 0)->nullable();
            $table->unsignedInteger('stock')->default(0)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['sneaker_id', 'color_id', 'size_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sneaker_variants');
    }
};
