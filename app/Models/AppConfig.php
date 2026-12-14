<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppConfig extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'min_app_version_code',
        'maintenance_mode',
        'announcement_text',
        'support_email',
        'support_whatsapp',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_app_version_code' => 'integer',
            'maintenance_mode' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'min_app_version_code' => 2,
                'maintenance_mode' => false,
                'announcement_text' => '',
                'support_email' => (string) config('arcmove.support_email', 'support@arcmove.web.id'),
                'support_whatsapp' => (string) config('arcmove.support_whatsapp', '6281234567890'),
            ],
        );
    }
}
