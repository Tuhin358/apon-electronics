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
        Schema::create('users', function (Blueprint $table) {
            $table->id()->autoIncrement();

            // Basic Info
            $table->string('name');
            $table->string('username')->nullable()->unique(); // Optional, for login
            $table->string('email')->unique();
            $table->string('phone')->nullable()->unique();

            // Auth
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->rememberToken();

            // Profile
            $table->string('avatar')->nullable(); // Profile picture
            $table->enum('gender',["male","female","other"])->nullable();
            $table->date('dob')->nullable();
            $table->text('bio')->nullable();
            $table->string('language')->default('en');
            $table->string('timezone')->nullable();

            // Role & Status
            $table->enum('status', ['active', 'inactive', 'pending', 'banned'])->default('active');

            // Login tracking
            $table->ipAddress('last_login_ip')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('login_device')->nullable();

            // Timestamps
            $table->timestamps();

            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
