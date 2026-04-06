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
        Schema::create('configurations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('organization_name')->nullable();
            $table->string('domain_name')->nullable();
            $table->string('email', 100)->nullable();
            $table->integer('percentage')->nullable();
            $table->string('short', 20)->nullable();
            $table->text('meta_title')->nullable();
            $table->text('meta_keyword')->nullable();
            $table->text('meta_content')->nullable();
            $table->string('timezone', 100)->nullable();
            $table->string('author')->nullable();
            $table->boolean('sms_notification')->default(false);
            $table->boolean('email_notification')->default(false);
            $table->boolean('guest_login')->default(false);
            $table->boolean('front_end')->default(false);
            $table->integer('slides')->default(0);
            $table->integer('translate')->default(0);
            $table->boolean('certificate')->default(true);
            $table->text('contact')->nullable();
            $table->text('email_contact')->nullable();
            $table->integer('currency')->nullable();
            $table->string('photo', 100)->nullable();
            $table->string('signature', 100)->nullable();
            $table->string('date_format', 25)->nullable();
            $table->integer('min_limit')->nullable();
            $table->integer('max_limit')->nullable();
            $table->integer('captcha_type')->nullable();
            $table->integer('dir_type')->nullable();
            $table->string('language', 6)->nullable();
            $table->boolean('panel1')->default(true);
            $table->boolean('panel2')->default(true);
            $table->boolean('panel3')->default(true);
            $table->boolean('ads')->default(true);
            $table->boolean('testimonial')->default(true);
            $table->string('color', 200)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configurations');
    }
};
