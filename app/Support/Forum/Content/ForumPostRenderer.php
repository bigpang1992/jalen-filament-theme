<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumContent;
use Illuminate\Support\Str;

final class ForumPostRenderer
{
    public static function render(ForumPost $post, ForumThread $thread, ?ForumProfile $profile): string
    {
        $body = (string) $post->body;
        if (! ForumHiddenContent::has($body)) {
            return ForumContent::render($body);
        }
        $allowed = $profile !== null && (
            ForumAccess::canSeeHidden($profile, $thread)
            || ($post->isOwnedBy((int) $profile->customer_id) && ForumAccess::canReadBody($profile, $thread))
        );

        return $allowed ? self::revealed($body) : self::masked($body);
    }

    public static function revealed(string $body): string
    {
        if (! ForumHiddenContent::has($body)) {
            return ForumContent::render($body);
        }
        return '<div class="jf-forum-hidden jf-forum-hidden--open">'.e(__('forum_content.hidden_open')).'</div>'
            .ForumContent::renderRevealed($body);
    }

    private static function masked(string $body): string
    {
        $marker = self::marker();
        $markdown = ForumHiddenContent::strip($body, "\n\n".$marker."\n\n");

        return self::replaceMarker(ForumContent::render($markdown), $marker, 'jf-forum-hidden', (string) __('forum_content.hidden_locked'));
    }

    private static function replaceMarker(string $html, string $marker, string $class, string $text): string
    {
        $text = e($text);
        $html = str_replace('<p>'.$marker.'</p>', '<div class="'.$class.'">'.$text.'</div>', $html);
        if (! str_contains($html, $marker)) {
            return $html;
        }

        return (string) preg_replace_callback('/<[^>]*>|'.$marker.'/', static fn (array $m): string => $m[0] === $marker
            ? '<span class="'.$class.'">'.$text.'</span>'
            : str_replace($marker, '', $m[0]), $html);
    }

    private static function marker(): string
    {
        return 'FORUMHIDDEN'.Str::upper(Str::random(16));
    }
}
