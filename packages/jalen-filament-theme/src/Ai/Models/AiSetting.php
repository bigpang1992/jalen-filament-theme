<?php

namespace Jalen\FilamentTheme\Ai\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * AI 文案 BYOK 单例（foundation_ai_settings）。
 *
 * @property int $id
 * @property bool $enabled
 * @property string|null $provider
 * @property string|null $base_url
 * @property string|null $api_key
 * @property string|null $model
 * @property int $timeout
 * @property string|null $tone
 * @property string|null $default_locale
 */
class AiSetting extends Model
{
    protected $table = 'foundation_ai_settings';

    protected $fillable = [
        'enabled',
        'provider',
        'base_url',
        'api_key',
        'model',
        'timeout',
        'tone',
        'default_locale',
    ];

    private static ?self $resolved = null;

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'timeout' => 'integer',
        ];
    }

    public static function current(): self
    {
        if (self::$resolved instanceof self) {
            return self::$resolved;
        }

        if (! Schema::hasTable((new static())->getTable())) {
            return self::$resolved = static::makeDefaults();
        }

        return self::$resolved = static::query()->first() ?? static::makeDefaults();
    }

    public static function forgetCurrent(): void
    {
        self::$resolved = null;
    }

    public static function makeDefaults(): self
    {
        $defaults = config('jalen-ai.defaults', []);

        return new static([
            'enabled' => false,
            'provider' => $defaults['provider'] ?? 'deepseek',
            'base_url' => $defaults['base_url'] ?? 'https://api.deepseek.com/v1',
            'api_key' => null,
            'model' => $defaults['model'] ?? 'deepseek-chat',
            'timeout' => (int) ($defaults['timeout'] ?? 60),
            'tone' => $defaults['tone'] ?? 'professional',
            'default_locale' => $defaults['default_locale'] ?? 'zh_CN',
        ]);
    }

    public function isReady(): bool
    {
        return $this->enabled
            && filled($this->base_url)
            && filled($this->model)
            && filled($this->apiKeyPlain());
    }

    public function apiKeyPlain(): ?string
    {
        if (blank($this->api_key)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $this->api_key);
        } catch (\Throwable) {
            return null;
        }
    }

    public function apiKeyHint(): ?string
    {
        $plain = $this->apiKeyPlain();
        if ($plain === null || $plain === '') {
            return null;
        }

        $len = mb_strlen($plain);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return str_repeat('*', max(4, $len - 4)).mb_substr($plain, -4);
    }

    public function setApiKeyPlain(?string $plain): void
    {
        if ($plain === null || $plain === '') {
            $this->api_key = null;

            return;
        }

        $this->api_key = Crypt::encryptString($plain);
    }

    public function normalizedBaseUrl(): string
    {
        return rtrim((string) $this->base_url, '/');
    }
}
