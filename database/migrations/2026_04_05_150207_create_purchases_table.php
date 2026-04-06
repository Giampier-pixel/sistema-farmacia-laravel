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
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rack_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch_no', 100)->nullable();
            $table->string('packet', 200)->nullable();
            $table->string('quantity_piece', 155)->nullable();
            $table->string('name', 200)->nullable();
            $table->string('onlyprice', 200)->nullable();
            $table->string('discount', 200)->nullable();
            $table->string('tax', 200)->nullable();
            $table->string('price', 150)->nullable();
            $table->string('price_one_piece', 255)->nullable();
            $table->integer('qty')->nullable();
            $table->string('invoice_no', 100)->nullable();
            $table->string('metre', 110)->nullable();
            $table->string('pieces', 100)->nullable();
            $table->string('size', 100)->nullable();
            $table->string('article_no', 200)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
