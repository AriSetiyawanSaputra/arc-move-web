<?php

namespace App\Models;

use Database\Factories\LicenseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class License extends Model
{
    /** @use HasFactory<LicenseFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_REVOKED = 'revoked';

    public const PLATFORM_ANDROID = 'android';

    public const PLATFORM_WINDOWS = 'windows';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'license_key',
        'status',
        'duration_days',
        'is_lifetime',
        'activated_at',
        'expires_at',
        'device_hash',
        'device_model',
        'session_token_hash',
        'last_verified_at',
        'windows_device_hash',
        'windows_device_model',
        'windows_session_token_hash',
        'windows_last_verified_at',
        'notes',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'session_token_hash',
        'windows_session_token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_days' => 'integer',
            'is_lifetime' => 'boolean',
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_verified_at' => 'datetime',
            'windows_last_verified_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<Order, $this>
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function isRevoked(): bool
    {
        return $this->status === self::STATUS_REVOKED;
    }

    public function isExpired(): bool
    {
        if ($this->status === self::STATUS_EXPIRED) {
            return true;
        }

        if ($this->is_lifetime) {
            return false;
        }

        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && ! $this->isExpired();
    }

    public function isBoundToAndroid(): bool
    {
        return filled($this->device_hash);
    }

    public function isBoundToWindows(): bool
    {
        return filled($this->windows_device_hash);
    }

    public function isBoundToDevice(): bool
    {
        return $this->isBoundToAndroid() || $this->isBoundToWindows();
    }

    /**
     * @param  Builder<License>  $query
     * @return Builder<License>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where(function (Builder $subQuery): void {
                $subQuery->where('is_lifetime', true)
                    ->orWhereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    /**
     * @param  Builder<License>  $query
     * @return Builder<License>
     */
    public function scopeRevoked(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_REVOKED);
    }

    /**
     * @param  Builder<License>  $query
     * @return Builder<License>
     */
    public function scopeBound(Builder $query): Builder
    {
        return $query->where(function (Builder $subQuery): void {
            $subQuery->whereNotNull('device_hash')
                ->orWhereNotNull('windows_device_hash');
        });
    }
}
