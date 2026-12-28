<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum;

use App\Models\Forum\ForumImage;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumProfiles;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ForumImageController extends ForumController
{
    public function show(string $locale, string $file): StreamedResponse
    {
        $token = ForumImages::tokenFrom(ForumImages::URL_PREFIX.$file);
        $image = $token ? ForumImage::query()->where('token', $token)->first() : null;
        $disk = Storage::disk(ForumImages::DISK);

        abort_unless(
            $image
                && ForumImages::urlFor($image->token, $image->path) === ForumImages::URL_PREFIX.$file
                && $disk->exists($image->path)
                && ForumImages::canView($image, ForumProfiles::current()),
            404,
        );

        // 可见范围会随编辑、改价和退款变化，不交给共享缓存。
        return $disk->response($image->path, null, [
            'Cache-Control' => 'private, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
