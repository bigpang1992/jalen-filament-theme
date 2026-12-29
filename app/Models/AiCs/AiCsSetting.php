<?php

declare(strict_types=1);

namespace App\Models\AiCs;

use Illuminate\Database\Eloquent\Model;

/**
 * @property bool $enabled
 * @property bool $allow_order_lookup
 * @property array<string, string>|null $welcome
 */
class AiCsSetting extends Model
{
    protected $table = 'ai_cs_settings';

    protected $fillable = [
        'enabled',
        'allow_order_lookup',
        'welcome',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'allow_order_lookup' => 'boolean',
            'welcome' => 'array',
        ];
    }
}
