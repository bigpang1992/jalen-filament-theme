<?php

declare(strict_types=1);

namespace App\Support\Forum\Play\Props;

use App\Enums\Forum\ForumPropTarget;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumFilter;
use App\Support\Forum\ForumProfiles;
use Illuminate\Database\UniqueConstraintViolationException;

final class RenameEffect implements PropEffect
{
    public function target(): ForumPropTarget
    {
        return ForumPropTarget::Username;
    }

    public function isTimed(): bool
    {
        return false;
    }

    public function apply(PropUsage $usage): string
    {
        $name = trim((string) $usage->username);
        if (preg_match(ForumProfiles::USERNAME_PATTERN, $name) !== 1) {
            ForumAccess::fail('forum_play.error_username_invalid');
        }
        $filtered = ForumFilter::apply($name);
        if ($filtered['review'] || $filtered['text'] !== $name) {
            ForumAccess::fail('forum_play.error_username_invalid');
        }
        $old = (string) $usage->profile->username;
        if ($name === $old || ForumProfiles::isUsernameTaken($name)) {
            ForumAccess::fail('forum_play.error_username_taken');
        }

        try {
            $usage->profile->forceFill(['username' => $name])->save();
        } catch (UniqueConstraintViolationException) {
            ForumAccess::fail('forum_play.error_username_taken');
        }

        return $old.' → '.$name;
    }
}
