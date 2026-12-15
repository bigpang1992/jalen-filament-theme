<?php

namespace Jalen\FilamentTheme\Support;

use Illuminate\Validation\ValidationException;

/**
 * Filament / Livewire 表单校验失败的统一抛法。
 *
 * 表单态挂在 data.* 下；不带前缀的 key 不会挂到字段，也常无顶部提示，
 * 表现为「点保存没反应」。统一走这里，避免再漏前缀。
 */
final class FilamentValidation
{
    /**
     * @param  array<string, string|array<int, string>>  $messages  字段 => 文案（可省略 data. 前缀）
     */
    public static function fail(array $messages): never
    {
        $normalized = [];

        foreach ($messages as $field => $message) {
            $key = is_string($field) ? $field : (string) $field;
            if ($key !== '' && ! str_starts_with($key, 'data.')) {
                $key = 'data.'.$key;
            }
            $normalized[$key] = $message;
        }

        throw ValidationException::withMessages($normalized);
    }

    public static function failField(string $field, string $message): never
    {
        self::fail([$field => $message]);
    }
}
