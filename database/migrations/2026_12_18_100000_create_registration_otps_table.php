<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Stores pending signup mobile OTPs. No user account exists yet at the
     * time these rows are created, so there is no foreign key to users. Only
     * the hashed OTP is persisted; the raw OTP is never stored.
     */
    public function up(): void
    {
        Schema::create('registration_otps', function (Blueprint $table) {
            $table->id();
            $table->string('mobile_number', 20);
            $table->string('email')->nullable();
            $table->string('otp_hash', 128); // HMAC-SHA256 hex digest
            $table->string('purpose', 50)->default('registration');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['mobile_number', 'purpose']);
            $table->index(['ip_address', 'purpose']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registration_otps');
    }
};
