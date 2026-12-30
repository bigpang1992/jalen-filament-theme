<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 失效 URL → 规范 URL 的 301 重定向记录。
 *
 * @property int $id
 * @property string $from_path
 * @property string $to_path
 * @property int $hits
 */
class UrlRedirect extends Model
{
    protected $fillable = [
        'from_path',
        'to_path',
        'hits',
    ];

    protected function casts(): array
    {
        return [
            'hits' => 'integer',
        ];
    }

    /**
     * 登记或更新一条 301（相同路径忽略；规范化为前导斜杠且无尾斜杠的小写路径）。
     */
    public static function register(string $fromPath, string $toPath): ?self
    {
        $from = self::normalize($fromPath);
        $to = self::normalize($toPath);

        if ($from === '' || $to === '' || $from === $to) {
            return null;
        }

        return self::query()->updateOrCreate(
            ['from_path' => $from],
            ['to_path' => $to],
        );
    }

    public static function normalize(string $path): string
    {
        $path = trim($path);
        $path = preg_replace('#/{2,}#', '/', $path) ?? $path;

        if ($path === '' || $path === '/') {
            return '/';
        }

        return '/'.strtolower(trim($path, '/'));
    }
}
