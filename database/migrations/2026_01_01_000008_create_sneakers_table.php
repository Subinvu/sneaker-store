<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sneakers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 200);
            $table->string('slug', 220)->unique();
            $table->string('style_code', 50)->unique();
            $table->string('silhouette', 100)->nullable()->index();
            $table->enum('gender', ['men', 'women', 'unisex', 'kids'])->default('unisex')->index();
            $table->enum('fit_note', ['true_to_size', 'runs_small', 'runs_large'])->default('true_to_size');
            $table->string('upper_material', 100)->nullable();
            $table->decimal('price', 12, 0)->index();
            $table->decimal('sale_price', 12, 0)->nullable();
            $table->date('release_date')->nullable();
            $table->text('description')->nullable();
            $table->string('thumbnail_path', 255)->nullable();
            $table->enum('status', ['active', 'draft', 'out_of_stock'])->default('active')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sneakers');
    }
};
