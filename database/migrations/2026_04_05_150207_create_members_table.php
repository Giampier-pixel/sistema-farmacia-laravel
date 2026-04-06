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
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('member_id', 50)->nullable();
            $table->string('name')->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('password', 100)->nullable();
            $table->string('email', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('photo', 100)->nullable();
            $table->string('ip_address', 40)->nullable();
            $table->dateTime('last_login')->nullable();
            $table->string('login_ip', 40)->nullable();
            $table->date('login_date')->nullable();
            $table->string('otp', 40)->nullable();
            $table->string('status', 20)->default('Pending');
            $table->string('reg_code', 20)->nullable();
            $table->string('reg_status', 20)->default('Live');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
