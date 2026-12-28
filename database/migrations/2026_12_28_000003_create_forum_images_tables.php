<?php

use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumImages;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const LEGACY = '#/storage/(forum/\d{6}/(\d+)-[a-z0-9]+\.(?:jpe?g|png|webp|gif))#i';

    public function up(): void
    {
        Schema::create('forum_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('token', 32)->unique();
            $table->string('path');
            $table->timestamps();
        });

        Schema::create('forum_image_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('image_id')->constrained('forum_images')->cascadeOnDelete();
            $table->foreignId('thread_id')->constrained('forum_threads')->cascadeOnDelete();
            // 为空表示引用在付费帖的免费预览里。
            $table->foreignId('post_id')->nullable()->constrained('forum_posts')->cascadeOnDelete();
            $table->timestamps();
            $table->index(['thread_id', 'post_id']);
        });

        $this->migrateLegacy();
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_image_usages');
        Schema::dropIfExists('forum_images');
    }

    private function migrateLegacy(): void
    {
        $posts = DB::table('forum_posts')->where('body', 'like', '%/storage/forum/%');
        $threads = DB::table('forum_threads')->where('preview', 'like', '%/storage/forum/%');
        if (! $posts->exists() && ! $threads->exists()) {
            return;
        }

        $map = [];
        $rewrite = function (?string $text) use (&$map): string {
            return (string) preg_replace_callback(self::LEGACY, function (array $m) use (&$map): string {
                $map[$m[1]] ??= $this->relocate($m[1], (int) $m[2]);

                return $map[$m[1]] ?? $m[0];
            }, (string) $text);
        };

        $posts->chunkById(200, function ($rows) use ($rewrite): void {
            foreach ($rows as $row) {
                DB::table('forum_posts')->where('id', $row->id)->update(['body' => $rewrite($row->body)]);
            }
        });
        $threads->chunkById(200, function ($rows) use ($rewrite): void {
            foreach ($rows as $row) {
                DB::table('forum_threads')->where('id', $row->id)->update(['preview' => $rewrite($row->preview)]);
            }
        });

        ForumPost::query()->where('body', 'like', '%'.ForumImages::URL_PREFIX.'%')->chunkById(200, function ($rows): void {
            foreach ($rows as $post) {
                ForumImages::syncPost($post);
            }
        });
        ForumThread::query()->where('preview', 'like', '%'.ForumImages::URL_PREFIX.'%')->chunkById(200, function ($rows): void {
            foreach ($rows as $thread) {
                ForumImages::syncPreview($thread);
            }
        });
    }

    private function relocate(string $path, int $customerId): ?string
    {
        $public = Storage::disk('public');
        if (! $public->exists($path) || ! DB::table('customers')->where('id', $customerId)->exists()) {
            return null;
        }
        $token = Str::lower(Str::random(24));
        $target = ForumImages::pathFor($token, strtolower(pathinfo($path, PATHINFO_EXTENSION)));
        Storage::disk(ForumImages::DISK)->put($target, $public->get($path));
        DB::table('forum_images')->insert([
            'customer_id' => $customerId,
            'token' => $token,
            'path' => $target,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $public->delete($path);

        return ForumImages::urlFor($token, $target);
    }
};
