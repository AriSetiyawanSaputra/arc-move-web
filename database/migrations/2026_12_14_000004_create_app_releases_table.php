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
        Schema::create('app_releases', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('version_code')->unique();
            $table->string('version_name', 30);
            $table->string('file_path', 255);
            $table->unsignedBigInteger('file_size_bytes');
            $table->char('sha256_checksum', 64);
            $table->text('release_notes')->nullable();
            $table->boolean('is_latest')->default(false);
            $table->timestamps();

            $table->index('is_latest', 'idx_app_releases_latest');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_releases');
    }
};
