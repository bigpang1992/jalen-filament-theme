<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumSettings;
use Illuminate\Http\Request;

final class ForumContentView
{
    /**
     * @param  list<int>  $postIds
     * @return array<string, mixed>
     */
    public static function thread(ForumThread $thread, ?ForumProfile $profile, array $postIds): array
    {
        $attachments = $postIds !== [] && $thread->has_attachment && ForumSettings::bool('attachment_enabled')
            ? ForumAttachment::query()->where('thread_id', $thread->id)->whereIn('post_id', $postIds)->orderBy('id')->get()
            : collect();

        return [
            'tags' => ForumTags::forThread($thread),
            'attachments' => $attachments->groupBy('post_id'),
            'acquired' => $profile ? ForumAttachmentDownloads::acquiredIds((int) $profile->customer_id, $attachments->pluck('id')->map(fn ($id): int => (int) $id)->all()) : [],
            'revised' => $profile ? ForumRevisions::postsWithRevisions($postIds) : [],
            'fileExpCap' => $profile && $attachments->isNotEmpty() && ForumAttachmentSettings::canEditInThread($profile, $thread)
                ? ForumAttachmentSettings::maxExp($profile, $thread)
                : null,
            'fileCostCap' => ForumSettings::int('attachment_max_cost'),
        ];
    }

    /** @return array<string, mixed> */
    public static function compose(Request $request, ForumProfile $profile, ?ForumThread $thread): array
    {
        if ($thread) {
            $postId = (int) $thread->firstPost?->id;

            return [
                'draft' => null,
                'contentTags' => ForumTags::forThread($thread)->pluck('name')->implode(', '),
                'contentReadExp' => (int) $thread->read_exp,
                'contentAttachments' => $postId > 0 ? ForumAttachments::forPost($postId) : collect(),
            ];
        }

        $draftId = $request->query('draft');
        $draft = null;
        if ($draftId !== null && $draftId !== '') {
            $draft = is_scalar($draftId) && ctype_digit((string) $draftId) ? ForumDrafts::find($profile, (int) $draftId) : null;
            abort_if($draft === null, 404);
        } elseif (is_scalar($previous = old('draft_id')) && ctype_digit((string) $previous)) {
            $draft = ForumDrafts::find($profile, (int) $previous);
        }

        $data = [
            'draft' => $draft,
            'contentTags' => (string) $draft?->extra('tags', ''),
            'contentReadExp' => (int) $draft?->extra('read_exp', 0),
            'contentAttachments' => collect(),
        ];
        if ($draft) {
            $data['body'] = (string) $draft->body;
            $data['board'] = $draft->board_id ? ForumBoards::find((int) $draft->board_id) : null;
            $productId = (int) $draft->extra('product_id', 0);
            if ($productId > 0) {
                $data['productId'] = $productId;
            }
        }

        return $data;
    }

    public static function oldText(string $key, string $default = ''): string
    {
        $value = old($key, $default);

        return is_scalar($value) ? (string) $value : $default;
    }
}
