<?php

namespace App\Models;

use Database\Factories\AppReleaseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppRelease extends Model
{
    /** @use HasFactory<AppReleaseFactory> */
    use HasFactory;

    public const PLATFORM_ANDROID = 'android';

    public const PLATFORM_WINDOWS = 'windows';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'platform',
        'version_code',
        'version_name',
        'file_path',
        'external_download_url',
        'file_size_bytes',
        'sha256_checksum',
        'release_notes',
        'is_latest',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version_code' => 'integer',
            'file_size_bytes' => 'integer',
            'is_latest' => 'boolean',
        ];
    }

    /**
     * @param  Builder<AppRelease>  $query
     * @return Builder<AppRelease>
     */
    public function scopeLatestOnly(Builder $query): Builder
    {
        return $query->where('is_latest', true);
    }

    /**
     * @param  Builder<AppRelease>  $query
     * @return Builder<AppRelease>
     */
    public function scopeForPlatform(Builder $query, string $platform): Builder
    {
        return $query->where('platform', $platform);
    }

    public static function latestRelease(string $platform = self::PLATFORM_ANDROID): ?self
    {
        return static::query()
            ->forPlatform($platform)
            ->latestOnly()
            ->orderByDesc('version_code')
            ->first();
    }

    public function hasExternalDownloadUrl(): bool
    {
        return filled($this->external_download_url);
    }

    public function formattedFileSize(): string
    {
        $bytes = $this->file_size_bytes;

        if ($bytes === null || $bytes <= 0) {
            return '—';
        }

        if ($bytes >= 1_048_576) {
            return number_format($bytes / 1_048_576, 2).' MB';
        }

        if ($bytes >= 1_024) {
            return number_format($bytes / 1_024, 1).' KB';
        }

        return $bytes.' B';
    }
}
