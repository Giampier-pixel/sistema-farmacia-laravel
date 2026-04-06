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
        Schema::create('final_billings', function (Blueprint $table) {
            $table->id();
            $table->string('medicine_tax', 100)->nullable();
            $table->string('bill_tax', 100)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_id', 200)->nullable();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('medicine_name', 110)->nullable();
            $table->string('unitprice', 200)->nullable();
            $table->string('cashback', 200)->nullable();
            $table->string('calcD', 200)->nullable();
            $table->string('actualprice', 100)->nullable();
            $table->string('finaldiscount', 150)->nullable();
            $table->string('finaltax', 150)->nullable();
            $table->string('finaltotal', 150)->nullable();
            $table->string('customer_name', 255)->nullable();
            $table->string('customer_phone', 255)->nullable();
            $table->string('cashback_percentage', 150)->nullable();
            $table->string('doctor_name', 200)->nullable();
            $table->integer('quantity')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('final_billings');
    }
};
