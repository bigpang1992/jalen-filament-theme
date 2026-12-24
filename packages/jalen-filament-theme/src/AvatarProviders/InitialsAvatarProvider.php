<?php

namespace Jalen\FilamentTheme\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * 本地默认头像：SVG data URI，不依赖 ui-avatars 等外链。
 * CSP 已允许 img-src data:；无自定义头像或文件缺失时由 Panel 回退到此图。
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $name = $record instanceof Model
            ? Filament::getNameForDefaultAvatar($record)
            : (string) ($record->name ?? $record->getAuthIdentifier() ?? '');

        $initial = $this->initial($name);
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128" role="img" aria-hidden="true">
  <rect width="128" height="128" fill="#3f3a34"/>
  <text x="64" y="68" text-anchor="middle" dominant-baseline="middle" fill="#f5f0e8" font-family="system-ui,Segoe UI,sans-serif" font-size="64" font-weight="650">{$initial}</text>
</svg>
SVG;

        return 'data:image/svg+xml;charset=utf-8,'.rawurlencode($svg);
    }

    private function initial(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return 'A';
        }

        $first = mb_substr($trimmed, 0, 1);
        $letter = preg_replace('/[^\p{L}\p{N}]/u', '', $first) ?: 'A';

        return htmlspecialchars(mb_strtoupper($letter), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
