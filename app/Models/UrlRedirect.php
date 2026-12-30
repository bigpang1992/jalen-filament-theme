<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\TableExists;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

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
    public const CACHE_KEY = 'url_redirects:map';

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

    protected static function booted(): void
    {
        static::saving(static function (self $model): void {
            $model->from_path = self::normalize((string) $model->from_path);
            $model->to_path = self::normalize((string) $model->to_path);

            if (! self::isSafeRelativePath($model->to_path)) {
                throw new InvalidArgumentException('Redirect target must be a safe relative path.');
            }
            if ($model->from_path === $model->to_path) {
                throw new InvalidArgumentException('Redirect source and target cannot be identical.');
            }
        });

        static::saved(static fn (): bool => self::forgetCache());
        static::deleted(static fn (): bool => self::forgetCache());
    }

    /**
     * 登记或更新一条 301（相同路径忽略；规范化为前导斜杠且无尾斜杠的小写路径）。
     */
    public static function register(string $fromPath, string $toPath): ?self
    {
        $from = self::normalize($fromPath);
        $to = self::normalize($toPath);

        if ($from === '' || $to === '' || $from === '/' || $from === $to || ! self::isSafeRelativePath($to)) {
            return null;
        }

        return self::query()->updateOrCreate(
            ['from_path' => $from],
            ['to_path' => $to],
        );
    }

    /**
     * @return array<string, array{id: int, to_path: string}>
     */
    public static function cachedMap(): array
    {
        /** @var array<string, array{id: int, to_path: string}> $map */
        $map = Cache::flexible(self::CACHE_KEY, [300, 900], static function (): array {
            if (! TableExists::has('url_redirects')) {
                return [];
            }

            $out = [];
            foreach (self::query()->select(['id', 'from_path', 'to_path'])->get() as $row) {
                $out[(string) $row->from_path] = [
                    'id' => (int) $row->id,
                    'to_path' => (string) $row->to_path,
                ];
            }

            return $out;
        });

        return $map;
    }

    public static function forgetCache(): bool
    {
        return Cache::forget(self::CACHE_KEY);
    }

    public static function isSafeRelativePath(string $path): bool
    {
        return $path !== ''
            && str_starts_with($path, '/')
            && ! str_starts_with($path, '//')
            && ! str_contains($path, '\\')
            && ! str_contains($path, '?')
            && ! str_contains($path, '#');
    }

    public static function hasCycle(string $fromPath, string $toPath, ?int $ignoreId = null): bool
    {
        $visited = [self::normalize($fromPath) => true];
        $current = self::normalize($toPath);
        $depth = 0;

        while ($depth < 16) {
            if (isset($visited[$current])) {
                return true;
            }
            $visited[$current] = true;
            $next = self::query()
                ->when($ignoreId !== null, static fn ($q) => $q->whereKeyNot($ignoreId))
                ->where('from_path', $current)
                ->value('to_path');
            if (! is_string($next) || $next === '') {
                return false;
            }
            $current = self::normalize($next);
            $depth++;
        }

        return true;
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
