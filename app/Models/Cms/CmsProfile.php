<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasFrontI18n;
use App\Support\OfficialCatalog;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, mixed>|null $i18n
 * @property array<int, mixed>|null $stats
 */
class CmsProfile extends Model
{
    use HasFrontI18n;

    protected $table = 'cms_profiles';

    protected $guarded = [];

    protected $casts = [
        'i18n' => 'array',
        'stats' => 'array',
    ];

    /**
     * @return list<array{value: string, label: string}>
     */
    public function statItems(): array
    {
        $raw = $this->t('stats');
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if ((! is_array($raw) || $raw === []) && is_array($this->stats)) {
            $raw = OfficialCatalog::localizedStats($this->stats);
        }
        if (! is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $value = trim((string) ($row['value'] ?? ''));
            $label = trim((string) ($row['label'] ?? ''));
            if ($value === '' && $label === '') {
                continue;
            }
            $items[] = ['value' => $value, 'label' => $label];
        }

        return $items;
    }

    public static function current(): self
    {
        return once(function (): self {
            return static::query()->first() ?? new static();
        });
    }
}
