<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table): void {
            $table->string('windows_device_hash', 128)->nullable()->after('last_verified_at');
            $table->string('windows_device_model', 150)->nullable()->after('windows_device_hash');
            $table->string('windows_session_token_hash', 128)->nullable()->after('windows_device_model');
            $table->timestamp('windows_last_verified_at')->nullable()->after('windows_session_token_hash');

            $table->index('windows_device_hash', 'idx_licenses_windows_device_hash');
        });

        Schema::table('app_releases', function (Blueprint $table): void {
            $table->string('platform', 20)->default('android')->after('id');
            $table->string('external_download_url', 500)->nullable()->after('file_path');
            $table->string('file_path', 255)->nullable()->change();
            $table->unsignedBigInteger('file_size_bytes')->nullable()->change();
            $table->char('sha256_checksum', 64)->nullable()->change();

            $table->index('platform', 'idx_app_releases_platform');
            $table->dropUnique('app_releases_version_code_unique');
            $table->unique(['platform', 'version_code'], 'idx_app_releases_platform_version_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('app_releases')
            ->where('platform', '!=', 'android')
            ->delete();

        DB::table('app_releases')
            ->whereNull('file_path')
            ->update([
                'file_path' => '',
                'file_size_bytes' => 0,
                'sha256_checksum' => str_repeat('0', 64),
            ]);

        Schema::table('app_releases', function (Blueprint $table): void {
            $table->dropUnique('idx_app_releases_platform_version_code');
            $table->dropIndex('idx_app_releases_platform');
            $table->unique('version_code', 'app_releases_version_code_unique');

            $table->string('file_path', 255)->nullable(false)->change();
            $table->unsignedBigInteger('file_size_bytes')->nullable(false)->change();
            $table->char('sha256_checksum', 64)->nullable(false)->change();

            $table->dropColumn(['platform', 'external_download_url']);
        });

        Schema::table('licenses', function (Blueprint $table): void {
            $table->dropIndex('idx_licenses_windows_device_hash');
            $table->dropColumn([
                'windows_device_hash',
                'windows_device_model',
                'windows_session_token_hash',
                'windows_last_verified_at',
            ]);
        });
    }
};
