<?php

declare(strict_types=1);

namespace App\Enums\Forum;

/** 道具使用时需要的输入，前台据此渲染表单。 */
enum ForumPropTarget: string
{
    case Thread = 'thread';
    case ThreadColor = 'thread_color';
    case Username = 'username';
    case Self = 'self';

    public function needsThread(): bool
    {
        return $this === self::Thread || $this === self::ThreadColor;
    }
}
