<?php

declare(strict_types=1);

namespace App\Support\Distribution;

/**
 * 美国地址规范化工具：把州全名/变体收敛为 2 位 ISO 码，把 ZIP+4 截断为 5 位 ZIP。
 */
final class UsRegionNormalizer
{
    /** @var array<string, string> */
    private const STATE_MAP = [
        'ALABAMA' => 'AL', 'ALASKA' => 'AK', 'ARIZONA' => 'AZ', 'ARKANSAS' => 'AR',
        'CALIFORNIA' => 'CA', 'COLORADO' => 'CO', 'CONNECTICUT' => 'CT', 'DELAWARE' => 'DE',
        'DISTRICT OF COLUMBIA' => 'DC', 'WASHINGTON DC' => 'DC', 'FLORIDA' => 'FL', 'GEORGIA' => 'GA',
        'HAWAII' => 'HI', 'IDAHO' => 'ID', 'ILLINOIS' => 'IL', 'INDIANA' => 'IN',
        'IOWA' => 'IA', 'KANSAS' => 'KS', 'KENTUCKY' => 'KY', 'LOUISIANA' => 'LA',
        'MAINE' => 'ME', 'MARYLAND' => 'MD', 'MASSACHUSETTS' => 'MA', 'MICHIGAN' => 'MI',
        'MINNESOTA' => 'MN', 'MISSISSIPPI' => 'MS', 'MISSOURI' => 'MO', 'MONTANA' => 'MT',
        'NEBRASKA' => 'NE', 'NEVADA' => 'NV', 'NEW HAMPSHIRE' => 'NH', 'NEW JERSEY' => 'NJ',
        'NEW MEXICO' => 'NM', 'NEW YORK' => 'NY', 'NORTH CAROLINA' => 'NC', 'NORTH DAKOTA' => 'ND',
        'OHIO' => 'OH', 'OKLAHOMA' => 'OK', 'OREGON' => 'OR', 'PENNSYLVANIA' => 'PA',
        'RHODE ISLAND' => 'RI', 'SOUTH CAROLINA' => 'SC', 'SOUTH DAKOTA' => 'SD', 'TENNESSEE' => 'TN',
        'TEXAS' => 'TX', 'UTAH' => 'UT', 'VERMONT' => 'VT', 'VIRGINIA' => 'VA',
        'WASHINGTON' => 'WA', 'WEST VIRGINIA' => 'WV', 'WISCONSIN' => 'WI', 'WYOMING' => 'WY',
    ];

    public static function normalizeState(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $clean = strtoupper(trim((string) preg_replace('/[^A-Za-z\s]/', '', $raw)));
        $clean = (string) preg_replace('/\s+/', ' ', $clean);
        if ($clean === '') {
            return null;
        }

        if (strlen($clean) === 2 && in_array($clean, self::STATE_MAP, true)) {
            return $clean;
        }

        return self::STATE_MAP[$clean] ?? null;
    }

    public static function normalizeZip(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = (string) preg_replace('/\D/', '', $raw);
        if (strlen($digits) < 5) {
            return null;
        }

        return substr($digits, 0, 5);
    }

    public static function normalizeCountry(?string $raw): string
    {
        $code = strtolower(trim((string) $raw));
        if (in_array($code, ['usa', 'united states', 'united states of america'], true)) {
            return 'us';
        }

        return strlen($code) === 2 ? $code : 'us';
    }

    /** @return array<string, string> */
    public static function stateOptions(): array
    {
        $options = [];
        foreach (self::STATE_MAP as $name => $abbr) {
            if (! isset($options[$abbr])) {
                $options[$abbr] = $abbr.' - '.ucwords(strtolower($name));
            }
        }
        ksort($options);

        return $options;
    }
}
