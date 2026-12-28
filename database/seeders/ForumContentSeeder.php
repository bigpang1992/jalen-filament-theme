<?php

namespace Database\Seeders;

use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumThread;
use App\Support\Forum\Content\ForumAttachmentFile;
use App\Support\Forum\Content\ForumAttachments;
use App\Support\Forum\Content\ForumTags;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ForumContentSeeder extends Seeder
{
    private const TAGS = [
        '护眼台灯用了一个月，聊聊真实感受' => ['桌面好物', '测评'],
        '铝合金手机支架：视频会议的好帮手' => ['桌面好物', '数码'],
        '秋天泡一壶乌龙茶的小技巧' => ['茶饮', '生活'],
        '十分钟整理桌面的清单' => ['桌面好物', '收纳'],
        '帆布托特包开箱' => ['开箱', '生活'],
    ];

    private const ATTACHMENT_THREAD = '十分钟整理桌面的清单';

    public function run(): void
    {
        $threads = ForumThread::query()
            ->whereIn('title', array_keys(self::TAGS))
            ->where('price', '<=', 0)
            ->with('firstPost')
            ->get();

        foreach ($threads as $thread) {
            ForumTags::sync($thread, self::TAGS[$thread->title]);
            if ($thread->title === self::ATTACHMENT_THREAD) {
                $this->seedAttachment($thread);
            }
        }
    }

    private function seedAttachment(ForumThread $thread): void
    {
        $post = $thread->firstPost;
        if (! $post || ! $this->canWriteFiles() || ForumAttachment::query()->where('post_id', $post->id)->exists()) {
            return;
        }
        $content = "桌面整理清单（演示附件）\n1. 清空桌面\n2. 按使用频率分区\n3. 线材集中收纳\n4. 只留当天要用的物品\n";
        $path = ForumAttachmentFile::randomPath();
        Storage::disk(ForumAttachmentFile::DISK)->put($path, $content);
        ForumAttachment::query()->create([
            'thread_id' => $thread->id,
            'post_id' => $post->id,
            'customer_id' => $post->customer_id,
            'name' => '桌面整理清单.txt',
            'path' => $path,
            'mime' => 'text/plain',
            'size' => strlen($content),
            'min_exp' => 0,
            'credit_cost' => 5,
        ]);
        ForumAttachments::syncThreadFlag($thread);
    }

    private function canWriteFiles(): bool
    {
        if (! app()->runningUnitTests()) {
            return true;
        }
        $normalize = static fn (string $path): string => rtrim(str_replace('\\', '/', $path), '/');

        return $normalize(Storage::disk(ForumAttachmentFile::DISK)->path('')) !== $normalize((string) config('filesystems.disks.'.ForumAttachmentFile::DISK.'.root'));
    }
}
