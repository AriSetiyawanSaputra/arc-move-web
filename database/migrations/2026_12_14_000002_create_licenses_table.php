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
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->string('license_key', 24)->unique('idx_licenses_key');
            $table->string('status', 20)->default('active');
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->boolean('is_lifetime')->default(false);
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->char('device_hash', 64)->nullable();
            $table->string('device_model', 120)->nullable();
            $table->char('session_token_hash', 64)->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status', 'idx_licenses_status');
            $table->index('device_hash', 'idx_licenses_device_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
