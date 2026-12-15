<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_carrier', 50)->nullable()->after('order_status');
            $table->timestamp('confirmed_at')->nullable()->after('tracking_code');
            $table->timestamp('shipped_at')->nullable()->after('confirmed_at');
            $table->timestamp('completed_at')->nullable()->after('shipped_at');
            $table->string('completion_source', 30)->nullable()->after('completed_at');

            $table->unique('tracking_code');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['tracking_code']);
            $table->dropColumn([
                'shipping_carrier',
                'confirmed_at',
                'shipped_at',
                'completed_at',
                'completion_source',
            ]);
        });
    }
};
