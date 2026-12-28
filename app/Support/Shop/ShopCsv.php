<?php

declare(strict_types=1);

namespace App\Support\Shop;

final class ShopCsv
{
    /**
     * @param  list<mixed>  $row
     * @return list<mixed>
     */
    public static function row(array $row): array
    {
        return array_map(self::cell(...), $row);
    }

    /** 防止表格软件把单元格当作公式执行。 */
    public static function cell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }
        if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value) === 1 || preg_match('/^[\t\r\n]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
