<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('final_billings', function (Blueprint $table) {
            $table->string('bill_num', 100)->nullable()->after('id');
            $table->string('price', 200)->nullable()->after('unitprice');
            $table->string('discount', 200)->nullable()->after('price');
            $table->string('tax', 200)->nullable()->after('discount');
        });

        Schema::table('sold_billings', function (Blueprint $table) {
            $table->string('bill_num', 100)->nullable()->after('id');
            $table->string('price', 200)->nullable()->after('unitprice');
            $table->string('discount', 200)->nullable()->after('price');
            $table->string('tax', 200)->nullable()->after('discount');
        });
    }

    public function down(): void
    {
        Schema::table('final_billings', function (Blueprint $table) {
            $table->dropColumn(['bill_num', 'price', 'discount', 'tax']);
        });

        Schema::table('sold_billings', function (Blueprint $table) {
            $table->dropColumn(['bill_num', 'price', 'discount', 'tax']);
        });
    }
};
