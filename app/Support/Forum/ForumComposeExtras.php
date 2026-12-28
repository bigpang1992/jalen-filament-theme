<?php

declare(strict_types=1);

namespace App\Support\Forum;

use Illuminate\Http\UploadedFile;

/** 发帖、回复与编辑时的扩展字段。null 表示本次提交未携带该字段，保持原值。 */
final readonly class ForumComposeExtras
{
    /**
     * @param  list<string>|null  $tags
     * @param  list<UploadedFile>  $attachments
     * @param  list<int>  $removeAttachments
     */
    public function __construct(
        public ?array $tags = null,
        public ?int $readExp = null,
        public int $bounty = 0,
        public array $attachments = [],
        public int $attachmentCost = 0,
        public int $attachmentMinExp = 0,
        public array $removeAttachments = [],
        public ?int $draftId = null,
    ) {}
}
