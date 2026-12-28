<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Props;

use App\Enums\Forum\ForumPropEffect;
use App\Models\Forum\ForumProp;

final class PropEffects
{
    public static function for(ForumPropEffect $effect): PropEffect
    {
        return match ($effect) {
            ForumPropEffect::Sticky => new StickyEffect,
            ForumPropEffect::Highlight => new HighlightEffect,
            ForumPropEffect::Bump => new BumpEffect,
            ForumPropEffect::Rename => new RenameEffect,
            ForumPropEffect::Checkin => new CheckinEffect,
        };
    }

    public static function of(ForumProp $prop): ?PropEffect
    {
        $type = $prop->effectType();

        return $type === null ? null : self::for($type);
    }

    /** @return list<string> */
    public static function threadEffects(): array
    {
        return array_values(array_map(
            fn (ForumPropEffect $effect): string => $effect->value,
            array_filter(ForumPropEffect::cases(), fn (ForumPropEffect $effect): bool => self::for($effect)->target()->needsThread()),
        ));
    }
}
