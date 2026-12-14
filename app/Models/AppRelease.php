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

    /**
     * @var list<string>
     */
    protected $fillable = [
        'version_code',
        'version_name',
        'file_path',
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

    public static function latestRelease(): ?self
    {
        return static::query()
            ->latestOnly()
            ->orderByDesc('version_code')
            ->first();
    }

    public function formattedFileSize(): string
    {
        $bytes = $this->file_size_bytes;

        if ($bytes >= 1_048_576) {
            return number_format($bytes / 1_048_576, 2).' MB';
        }

        if ($bytes >= 1_024) {
            return number_format($bytes / 1_024, 1).' KB';
        }

        return $bytes.' B';
    }
}
