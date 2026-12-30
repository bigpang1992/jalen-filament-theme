<?php

declare(strict_types=1);

namespace App\Support\Forum\Content;

use App\Exceptions\ForumMediaException;
use App\Models\Forum\ForumImage;
use App\Support\Forum\ForumImages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** 把公开图片复制为会员名下的私有论坛图片，同一会员相同内容只存一份。 */
final class ForumImageCopier
{
    /** @var array<string, array{bytes: string, extension: string, hash: string}|null> */
    private array $sources = [];

    /** @var list<array{token: string, path: string}> */
    private array $created = [];

    /**
     * @param  array<int, list<string>>  $wanted  会员 ID => 公开图片地址
     * @return array<int, array<string, string>> 会员 ID => [公开地址 => 私有地址]，无法复制的地址不会出现
     */
    public function copy(array $wanted): array
    {
        $pending = [];
        foreach ($wanted as $customerId => $sources) {
            foreach ($sources as $src) {
                $source = $this->source($src);
                if ($source !== null) {
                    $pending[$customerId][$src] = $source;
                }
            }
        }
        if ($pending === []) {
            return [];
        }

        $existing = $this->existing($pending);
        $rows = [];
        $written = [];
        $now = now();
        $disk = Storage::disk(ForumImages::DISK);
        try {
            foreach ($pending as $customerId => $sources) {
                foreach ($sources as $source) {
                    $key = $customerId.':'.$source['hash'];
                    if (isset($existing[$key]) || isset($rows[$key])) {
                        continue;
                    }
                    $token = Str::lower(Str::random(24));
                    $path = ForumImages::pathFor($token, $source['extension']);
                    if (! $disk->put($path, $source['bytes'])) {
                        throw new ForumMediaException('forum_image_copy_failed', 500, 'forum image copy failed');
                    }
                    $written[] = ['token' => $token, 'path' => $path];
                    $rows[$key] = ['customer_id' => $customerId, 'token' => $token, 'path' => $path, 'source_hash' => $source['hash'], 'created_at' => $now, 'updated_at' => $now];
                }
            }
            if ($rows !== []) {
                ForumImage::query()->insertOrIgnore(array_values($rows));
            }
        } catch (Throwable $e) {
            $disk->delete(array_column($written, 'path'));
            throw $e;
        }

        if ($rows !== []) {
            $existing = $this->existing($pending);
            $this->remember($written, $existing);
        }

        $map = [];
        foreach ($pending as $customerId => $sources) {
            foreach ($sources as $src => $source) {
                $url = $existing[$customerId.':'.$source['hash']] ?? null;
                if ($url !== null) {
                    $map[$customerId][$src] = $url;
                }
            }
        }

        return $map;
    }

    public function discard(): void
    {
        if ($this->created === []) {
            return;
        }
        $unused = ForumImage::query()
            ->whereIn('token', array_column($this->created, 'token'))
            ->whereDoesntHave('usages')
            ->pluck('path', 'id');
        if ($unused->isNotEmpty()) {
            ForumImage::query()->whereKey($unused->keys()->all())->delete();
            Storage::disk(ForumImages::DISK)->delete($unused->values()->all());
        }
        $this->created = [];
    }

    /** @return array{bytes: string, extension: string, hash: string}|null */
    private function source(string $src): ?array
    {
        if (! array_key_exists($src, $this->sources)) {
            $this->sources[$src] = ForumPublicImageSource::read($src);
        }

        return $this->sources[$src];
    }

    /**
     * @param  array<int, array<string, array{bytes: string, extension: string, hash: string}>>  $pending
     * @return array<string, string>
     */
    private function existing(array $pending): array
    {
        $hashes = [];
        foreach ($pending as $sources) {
            foreach ($sources as $source) {
                $hashes[$source['hash']] = true;
            }
        }
        $disk = Storage::disk(ForumImages::DISK);
        $out = [];
        $stale = [];
        $images = ForumImage::query()
            ->whereIn('customer_id', array_keys($pending))
            ->whereIn('source_hash', array_keys($hashes))
            ->get(['id', 'customer_id', 'token', 'path', 'source_hash']);
        foreach ($images as $image) {
            if (! $disk->exists($image->path)) {
                $stale[] = $image->id;

                continue;
            }
            $out[$image->customer_id.':'.$image->source_hash] = ForumImages::urlFor($image->token, $image->path);
        }
        if ($stale !== []) {
            ForumImage::query()->whereKey($stale)->update(['source_hash' => null]);
        }

        return $out;
    }

    /**
     * @param  list<array{token: string, path: string}>  $written
     * @param  array<string, string>  $existing
     */
    private function remember(array $written, array $existing): void
    {
        $kept = array_flip($existing);
        $mine = [];
        foreach ($written as $file) {
            if (isset($kept[ForumImages::urlFor($file['token'], $file['path'])])) {
                $mine[] = $file;

                continue;
            }
            Storage::disk(ForumImages::DISK)->delete($file['path']);
        }
        $this->created = [...$this->created, ...$mine];
        if (DB::transactionLevel() > 0) {
            ForumFileCleanup::onRollback(ForumImages::DISK, array_column($mine, 'path'));
        }
    }
}
