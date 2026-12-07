<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sneaker_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('sneaker_variants')->nullOnDelete();

            $table->string('sneaker_name_snapshot', 200);
            $table->string('sku_snapshot', 64);
            $table->string('color_snapshot', 50);
            $table->string('size_snapshot', 10);
            $table->string('thumbnail_snapshot', 255)->nullable();

            $table->decimal('unit_price', 12, 0);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 12, 0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
