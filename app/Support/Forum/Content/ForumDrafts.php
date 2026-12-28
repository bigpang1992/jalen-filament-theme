<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Models\Forum\ForumDraft;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumSettings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class ForumDrafts
{
    public const BODY_MAX = 20000;

    public static function limit(): int
    {
        return ForumSettings::int('draft_limit');
    }

    /** @return LengthAwarePaginator<int, ForumDraft> */
    public static function list(ForumProfile $profile): LengthAwarePaginator
    {
        return ForumDraft::query()
            ->ownedBy((int) $profile->customer_id)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(20);
    }

    public static function find(ForumProfile $profile, int $id): ?ForumDraft
    {
        return ForumDraft::query()->ownedBy((int) $profile->customer_id)->find($id);
    }

    /**
     * @param  array<string, mixed>  $input  已校验的字段
     */
    public static function save(ForumProfile $profile, array $input, ?int $draftId = null): ForumDraft
    {
        $limit = self::limit();
        if ($limit <= 0) {
            ForumAccess::fail('forum_content.error_draft_disabled');
        }
        if (! ForumAccess::can($profile, ForumAccess::POST)) {
            ForumAccess::deny('no_permission');
        }
        $title = trim((string) ($input['title'] ?? ''));
        $body = (string) ($input['body'] ?? '');
        if ($title === '' && trim($body) === '') {
            ForumAccess::fail('forum_content.error_draft_empty');
        }

        $boardId = (int) ($input['board_id'] ?? 0);
        $board = $boardId > 0 ? ForumBoards::find($boardId) : null;
        if ($board && ($board->isCategory() || ! ForumAccess::canViewBoard($profile, $board))) {
            $board = null;
        }
        $attributes = [
            'board_id' => $board?->id,
            'title' => mb_substr($title, 0, 120),
            'body' => $body,
            'data' => self::extras($input),
        ];
        $customerId = (int) $profile->customer_id;

        return DB::transaction(function () use ($profile, $customerId, $draftId, $attributes, $limit): ForumDraft {
            ForumProfile::query()->whereKey($profile->id)->lockForUpdate()->first();
            if ($draftId !== null) {
                $draft = ForumDraft::query()->ownedBy($customerId)->lockForUpdate()->find($draftId)
                    ?? ForumAccess::fail('forum_content.error_draft_missing');
                $draft->forceFill($attributes)->save();

                return $draft;
            }
            if (ForumDraft::query()->ownedBy($customerId)->count() >= $limit) {
                ForumAccess::fail('forum_content.error_draft_limit', ['n' => $limit]);
            }

            return ForumDraft::query()->create([...$attributes, 'customer_id' => $customerId]);
        });
    }

    public static function assertCanCreate(ForumProfile $profile): void
    {
        $limit = self::limit();
        if ($limit <= 0) {
            ForumAccess::fail('forum_content.error_draft_disabled');
        }
        if (! ForumAccess::can($profile, ForumAccess::POST)) {
            ForumAccess::deny('no_permission');
        }
        if (ForumDraft::query()->ownedBy((int) $profile->customer_id)->count() >= $limit) {
            ForumAccess::fail('forum_content.error_draft_limit', ['n' => $limit]);
        }
    }

    public static function delete(ForumProfile $profile, int $id): bool
    {
        return ForumDraft::query()->ownedBy((int) $profile->customer_id)->whereKey($id)->delete() > 0;
    }

    /** 发布时消耗草稿；草稿不存在或不属于本人时拒绝，避免同一草稿重复发布。 */
    public static function consume(ForumProfile $profile, int $id): void
    {
        if (! self::delete($profile, $id)) {
            ForumAccess::fail('forum_content.error_draft_missing');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function extras(array $input): array
    {
        return array_filter([
            'tags' => implode(', ', array_slice(ForumTags::parse((string) ($input['tags'] ?? '')), 0, max(1, ForumTags::limit()))),
            'read_exp' => (int) ($input['read_exp'] ?? 0),
            'type_id' => (int) ($input['type_id'] ?? 0),
            'product_id' => (int) ($input['product_id'] ?? 0),
            'price' => (float) ($input['price'] ?? 0),
            'preview' => (string) ($input['preview'] ?? ''),
            'poll' => (string) ($input['poll'] ?? ''),
        ], fn (mixed $value): bool => $value !== '' && $value !== 0 && $value !== 0.0);
    }
}
