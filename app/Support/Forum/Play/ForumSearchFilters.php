<?php

declare(strict_types=1);

namespace App\Support\Forum\Play;

use App\Enums\Forum\ForumSearchRange;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumFeed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final readonly class ForumSearchFilters
{
    public const SORTS = [ForumFeed::SORT_LATEST, ForumFeed::SORT_NEW, ForumFeed::SORT_HOT];

    public function __construct(
        public ?int $boardId,
        public string $author,
        public ForumSearchRange $range,
        public string $sort,
        public bool $digestOnly,
        public bool $titleOnly,
    ) {}

    public static function fromRequest(Request $request, ?ForumProfile $profile): self
    {
        $board = self::text($request, 'board');
        $boardId = ctype_digit($board) ? (int) $board : null;
        if ($boardId !== null && ! in_array($boardId, ForumAccess::visibleBoardIds($profile), true)) {
            $boardId = null;
        }
        $sort = self::text($request, 'sort');

        return new self(
            boardId: $boardId,
            author: mb_substr(self::text($request, 'author'), 0, 20),
            range: ForumSearchRange::tryFrom(self::text($request, 'range')) ?? ForumSearchRange::Any,
            sort: in_array($sort, self::SORTS, true) ? $sort : ForumFeed::SORT_LATEST,
            digestOnly: self::text($request, 'digest') === '1',
            titleOnly: self::text($request, 'title_only') === '1',
        );
    }

    public function canBrowse(): bool
    {
        return $this->author !== '' || $this->boardId !== null;
    }

    /** @return Builder<ForumThread> */
    public function query(?ForumProfile $profile, string $term): Builder
    {
        $query = match (true) {
            $term === '' => ForumFeed::visible($profile),
            $this->titleOnly => ForumFeed::visible($profile)->where('title', 'like', '%'.str_replace(['%', '_', '\\'], ' ', $term).'%'),
            default => ForumFeed::search($profile, $term)->reorder(),
        };

        if ($this->boardId !== null) {
            $ids = array_values(array_intersect(ForumBoards::descendantIds($this->boardId), ForumAccess::visibleBoardIds($profile)));
            $query->whereIn('board_id', $ids);
        }
        if ($this->author !== '') {
            $query->whereIn('customer_id', ForumProfile::query()->select('customer_id')->where('username', $this->author));
        }
        if (($days = $this->range->days()) !== null) {
            $query->where('created_at', '>=', now()->subDays($days));
        }
        if ($this->digestOnly) {
            $query->where('is_digest', true);
        }

        return ForumFeed::sort($query, $this->sort);
    }

    /** @return array<string, string|int> */
    public function toQuery(string $term): array
    {
        return array_filter([
            'q' => $term,
            'board' => $this->boardId,
            'author' => $this->author,
            'range' => $this->range === ForumSearchRange::Any ? null : $this->range->value,
            'sort' => $this->sort === ForumFeed::SORT_LATEST ? null : $this->sort,
            'digest' => $this->digestOnly ? 1 : null,
            'title_only' => $this->titleOnly ? 1 : null,
        ], fn ($value): bool => $value !== null && $value !== '');
    }

    /** @return array<int, string> */
    public static function boards(?ForumProfile $profile): array
    {
        $out = [];
        foreach (ForumAccess::visibleBoardIds($profile) as $id) {
            $out[$id] = ForumBoards::label(ForumBoards::find($id));
        }

        return $out;
    }

    private static function text(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }
}
