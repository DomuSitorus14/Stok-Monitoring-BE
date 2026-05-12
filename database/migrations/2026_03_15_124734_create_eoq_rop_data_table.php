<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('eoq_rop_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->float('monthly_demand')->default(0);
            $table->float('ordering_cost')->default(0);
            $table->float('holding_cost')->default(0);
            $table->integer('lead_time_days')->default(0);
            $table->float('safety_stock')->default(0);
            $table->float('eoq_result')->default(0);
            $table->float('rop_result')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eoq_rop_data');
    }
};
