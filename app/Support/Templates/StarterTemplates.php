<?php

declare(strict_types=1);

namespace App\Support\Templates;

/**
 * Starter 行业模板数据加载器：数据按行业拆分在 Starter/*.php，新增行业只加一个文件并在 FILES 注册。
 */
final class StarterTemplates
{
    /** @var list<string> */
    private const FILES = [
            'tech',
            'saas',
            'restaurant',
            'beauty',
            'edu',
            'clinic',
            'realty',
            'law',
            'portfolio',
            'consult',
            'brand',
            'event',
            'nonprofit',
            'local',
            'stay',
        ];

    /** @return list<array<string, mixed>> */
    public static function definitions(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $rows = [];
        foreach (self::FILES as $name) {
            /** @var list<array<string, mixed>> $part */
            $part = require __DIR__.'/Starter/'.$name.'.php';
            foreach ($part as $row) {
                $rows[] = $row;
            }
        }

        return $cache = $rows;
    }
}
