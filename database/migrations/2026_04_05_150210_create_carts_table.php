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
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('medicine_tax', 100)->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_id', 200)->nullable();
            $table->string('cus_type', 100)->nullable();
            $table->string('customer_name', 255)->nullable();
            $table->string('customer_phone', 255)->nullable();
            $table->string('doctor_name', 200)->nullable();
            $table->integer('quantity')->nullable();
            $table->string('price1', 100)->nullable();
            $table->string('price', 255)->nullable();
            $table->string('discount', 255)->nullable();
            $table->string('tax', 255)->nullable();
            $table->string('tprice', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
