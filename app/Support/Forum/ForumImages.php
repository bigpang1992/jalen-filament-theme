<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Forum\ForumImage;
use App\Models\Forum\ForumImageUsage;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Support\AdminUpload;
use Jalen\FilamentTheme\Support\Image\FileLogic;
use Throwable;

/**
 * 论坛上传图片统一放在私有磁盘，经 /forum/img/ 按引用位置鉴权输出。
 * 只有上传者自己的引用会改变图片的可见范围，别人转贴地址不会让付费图片公开。
 */
final class ForumImages
{
    public const MAX_KB = 2048;

    public const MAX_FILES = 5;

    public const MAX_PIXELS = 8000;

    public const DAILY_QUOTA = 100;

    public const DISK = 'local';

    public const URL_PREFIX = '/forum/img/';

    public const FILE_PATTERN = '[a-z0-9]{24}\.(?:jpe?g|png|webp|gif)';

    /** @return list<string> */
    public static function rules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp,gif', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:'.AdminUpload::maxKilobytes(self::MAX_KB), 'dimensions:max_width='.self::MAX_PIXELS.',max_height='.self::MAX_PIXELS];
    }

    /** @param  list<UploadedFile>  $files */
    public static function appendTo(ForumProfile $profile, string $body, array $files): string
    {
        if ($files === []) {
            return $body;
        }
        ForumAccess::authorize($profile, ForumAccess::UPLOAD);
        self::assertQuota((int) $profile->customer_id, min(count($files), self::MAX_FILES));

        $now = now();
        $rows = [];
        $lines = [];
        foreach (array_slice($files, 0, self::MAX_FILES) as $file) {
            $token = self::token();
            $path = self::store($file, $token);
            $rows[] = ['customer_id' => $profile->customer_id, 'token' => $token, 'path' => $path, 'created_at' => $now, 'updated_at' => $now];
            $lines[] = '![image]('.self::urlFor($token, $path).')';
        }
        ForumImage::query()->insert($rows);

        return rtrim($body)."\n\n".implode("\n\n", $lines);
    }

    public static function assertQuota(int $customerId, int $adding): void
    {
        $used = ForumImage::query()->where('customer_id', $customerId)->where('created_at', '>=', now()->startOfDay())->count();
        if ($used + $adding > self::DAILY_QUOTA) {
            ForumAccess::fail('forum_common.image_quota', ['n' => self::DAILY_QUOTA]);
        }
    }

    public static function storeBytes(int $customerId, string $bytes, string $extension): string
    {
        $token = self::token();
        $path = self::pathFor($token, $extension);
        Storage::disk(self::DISK)->put($path, $bytes);
        ForumImage::query()->create(['customer_id' => $customerId, 'token' => $token, 'path' => $path]);

        return self::urlFor($token, $path);
    }

    public static function pathFor(string $token, string $extension): string
    {
        return 'forum/'.substr($token, 0, 2).'/'.$token.'.'.$extension;
    }

    public static function urlFor(string $token, string $path): string
    {
        return self::URL_PREFIX.$token.'.'.pathinfo($path, PATHINFO_EXTENSION);
    }

    public static function tokenFrom(string $url): ?string
    {
        if (! str_starts_with($url, self::URL_PREFIX)) {
            return null;
        }
        $file = substr($url, strlen(self::URL_PREFIX));

        return preg_match('#^'.self::FILE_PATTERN.'$#', $file) === 1 ? strstr($file, '.', true) ?: null : null;
    }

    public static function syncPost(ForumPost $post): void
    {
        self::syncPosts([$post]);
    }

    /** @param  list<ForumPost>  $posts */
    public static function syncPosts(array $posts): void
    {
        if ($posts === []) {
            return;
        }
        ForumImageUsage::query()->whereIn('post_id', array_map(static fn (ForumPost $post): int => (int) $post->id, $posts))->delete();

        $usages = [];
        foreach ($posts as $post) {
            $tokens = self::tokens(ForumContent::images($post->body));
            if ($tokens === []) {
                continue;
            }
            $hidden = array_flip(self::tokens(ForumContent::hiddenImages($post->body)));
            foreach ($tokens as $token) {
                $usages[] = [
                    'owner' => (int) $post->customer_id,
                    'token' => $token,
                    'thread_id' => (int) $post->thread_id,
                    'post_id' => (int) $post->id,
                    'hidden' => isset($hidden[$token]),
                ];
            }
        }
        self::attach($usages);
    }

    public static function syncPreview(ForumThread $thread): void
    {
        ForumImageUsage::query()->where('thread_id', $thread->id)->whereNull('post_id')->delete();
        if (! $thread->isPaid()) {
            return;
        }
        self::attach(array_map(static fn (string $token): array => [
            'owner' => (int) $thread->customer_id,
            'token' => $token,
            'thread_id' => (int) $thread->id,
            'post_id' => null,
            'hidden' => false,
        ], self::tokens(ForumContent::visibleImages($thread->preview))));
    }

    public static function canView(ForumImage $image, ?ForumProfile $viewer): bool
    {
        $usages = ForumImageUsage::query()
            ->where('image_id', $image->id)
            ->with(['thread', 'post:id,thread_id,customer_id,status'])
            ->get()
            ->filter(fn (ForumImageUsage $usage): bool => self::isLive($usage));

        if ($usages->isEmpty()) {
            return $viewer !== null && (int) $viewer->customer_id === (int) $image->customer_id;
        }

        foreach ($usages as $usage) {
            if (self::isOpenUsage($usage)) {
                return true;
            }
        }

        if ($viewer === null) {
            return false;
        }

        foreach ($usages as $usage) {
            if (self::canReadUsage($usage, $viewer)) {
                return true;
            }
        }

        return false;
    }

    private static function isLive(ForumImageUsage $usage): bool
    {
        if (! $usage->thread || $usage->thread->status === ForumThread::DELETED) {
            return false;
        }

        return $usage->isPreview() || ($usage->post !== null && $usage->post->status !== ForumThread::DELETED);
    }

    private static function isOpenUsage(ForumImageUsage $usage): bool
    {
        $thread = $usage->thread;
        if ((int) $thread->read_exp > 0 || $usage->is_hidden || ! $thread->isPublished()) {
            return false;
        }
        $board = ForumBoards::find((int) $thread->board_id);
        if (! $board || ! ForumSettings::bool('guest_can_view') || ! ForumBoards::isPubliclyListed($board)) {
            return false;
        }

        return $usage->isPreview() || (! $thread->isPaid() && $usage->post->isPublished());
    }

    private static function canReadUsage(ForumImageUsage $usage, ForumProfile $viewer): bool
    {
        $thread = $usage->thread;
        $post = $usage->post;
        if (! ForumAccess::canOpenThread($viewer, $thread)) {
            return false;
        }
        if ($usage->isPreview()) {
            return ForumAccess::meetsReadExp($viewer, $thread);
        }
        if (! ForumAccess::canReadBody($viewer, $thread)) {
            return false;
        }
        $own = $post->isOwnedBy((int) $viewer->customer_id);
        if ($usage->is_hidden && ! $own && ! ForumAccess::canSeeHidden($viewer, $thread)) {
            return false;
        }
        if ($post->isPublished() || $own) {
            return true;
        }
        $board = ForumBoards::find((int) $thread->board_id);

        return $post->status === ForumThread::PENDING && $board !== null && ForumAccess::isModerator($viewer, $board);
    }

    /**
     * @param  list<string>  $urls
     * @return list<string>
     */
    private static function tokens(array $urls): array
    {
        return array_values(array_filter(array_map(self::tokenFrom(...), $urls)));
    }

    /** @param  list<array{owner: int, token: string, thread_id: int, post_id: int|null, hidden: bool}>  $usages */
    private static function attach(array $usages): void
    {
        if ($usages === []) {
            return;
        }
        $images = ForumImage::query()
            ->whereIn('token', array_values(array_unique(array_column($usages, 'token'))))
            ->get(['id', 'token', 'customer_id'])
            ->keyBy('token');
        // 旧迁移在 is_hidden 列出现前也会调用这里，只在确有隐藏图片时写入该列。
        $withHidden = in_array(true, array_column($usages, 'hidden'), true) && Schema::hasColumn('forum_image_usages', 'is_hidden');
        $now = now();
        $rows = [];
        foreach ($usages as $usage) {
            $image = $images->get($usage['token']);
            if (! $image || (int) $image->customer_id !== $usage['owner']) {
                continue;
            }
            $row = [
                'image_id' => $image->id,
                'thread_id' => $usage['thread_id'],
                'post_id' => $usage['post_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($withHidden) {
                $row['is_hidden'] = $usage['hidden'];
            }
            $rows[] = $row;
        }
        if ($rows !== []) {
            ForumImageUsage::query()->insert($rows);
        }
    }

    private static function store(UploadedFile $file, string $token): string
    {
        try {
            return app(FileLogic::class)->storeAdminImageAt($file, self::pathFor($token, 'webp'), self::DISK);
        } catch (Throwable $e) {
            report($e);
            ForumAccess::deny('upload_failed');
        }
    }

    private static function token(): string
    {
        return Str::lower(Str::random(24));
    }
}
