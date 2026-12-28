<?php

namespace App\Models\Forum;

use App\Models\Concerns\HasFrontI18n;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class ForumBoard extends Model
{
    use HasFrontI18n;

    public const MAX_DEPTH = 3;

    public const ACCESS_PUBLIC = 'public';

    public const ACCESS_MEMBER = 'member';

    public const ACCESS_LEVEL = 'level';

    public const ACCESS_GROUP = 'group';

    protected $table = 'forum_boards';

    protected $guarded = [];

    protected $casts = [
        'i18n' => 'array',
        'depth' => 'integer',
        'min_exp' => 'integer',
        'is_visible' => 'boolean',
        'thread_count' => 'integer',
        'post_count' => 'integer',
        'last_posted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (ForumBoard $board): void {
            $depth = 1;
            if ($board->parent_id) {
                $parent = self::query()->find($board->parent_id);
                $depth = $parent ? (int) $parent->depth + 1 : self::MAX_DEPTH + 1;
            }
            $moved = $board->exists && $board->isDirty('parent_id');
            $reshaped = $moved && $depth !== (int) $board->depth
                && ($board->children()->exists() || ($depth === 1 && $board->threads()->exists()));
            if ($depth > self::MAX_DEPTH || $reshaped) {
                throw ValidationException::withMessages(['parent_id' => __('admin.forum.board_depth_error')]);
            }
            $board->depth = $depth;
        });
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<ForumThreadType, $this> */
    public function types(): HasMany
    {
        return $this->hasMany(ForumThreadType::class, 'board_id')->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<ForumThread, $this> */
    public function threads(): HasMany
    {
        return $this->hasMany(ForumThread::class, 'board_id');
    }

    /** @return HasMany<ForumModerator, $this> */
    public function moderators(): HasMany
    {
        return $this->hasMany(ForumModerator::class, 'board_id');
    }

    /** @return BelongsTo<ForumThread, $this> */
    public function lastThread(): BelongsTo
    {
        return $this->belongsTo(ForumThread::class, 'last_thread_id');
    }

    /** @return BelongsTo<ForumGroup, $this> */
    public function requiredGroup(): BelongsTo
    {
        return $this->belongsTo(ForumGroup::class, 'required_group_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    public function isCategory(): bool
    {
        return (int) $this->depth === 1;
    }

    public function isPublic(): bool
    {
        return $this->is_visible && ($this->access_mode ?: self::ACCESS_PUBLIC) === self::ACCESS_PUBLIC;
    }
}
