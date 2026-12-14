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
        'notes',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'session_token_hash',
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

    public function isBoundToDevice(): bool
    {
        return filled($this->device_hash);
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
        return $query->whereNotNull('device_hash');
    }
}
