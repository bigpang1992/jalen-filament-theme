<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front\Forum\Content;

use App\Http\Controllers\Front\Forum\ForumController;
use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\Content\ForumAttachmentDownloads;
use App\Support\Forum\Content\ForumAttachmentFile;
use App\Support\Forum\Content\ForumAttachmentSettings;
use App\Support\Forum\Content\ForumContentInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ForumAttachmentController extends ForumController
{
    public function download(Request $request, string $locale, int $id): StreamedResponse
    {
        $profile = $this->profile();
        $attachment = $this->visible($profile, $id);
        $expected = $request->input('expected_cost');
        $expected = is_scalar($expected) && ctype_digit((string) $expected) ? (int) $expected : null;

        $attachment = ForumAttachmentDownloads::acquire($attachment, $profile, $expected);

        return Storage::disk(ForumAttachmentFile::DISK)->download($attachment->path, $attachment->name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function update(Request $request, string $locale, int $id): RedirectResponse
    {
        $profile = $this->profile();
        $attachment = $this->visible($profile, $id);
        $data = $request->validate([
            'credit_cost' => ['required', 'integer', 'min:0', 'max:'.ForumContentInput::EXP_MAX],
            'min_exp' => ['required', 'integer', 'min:0', 'max:'.ForumContentInput::EXP_MAX],
        ], [], [
            'credit_cost' => __('forum_content.attachment_cost'),
            'min_exp' => __('forum_content.attachment_min_exp'),
        ]);
        ForumAttachmentSettings::update($attachment, (int) $data['credit_cost'], (int) $data['min_exp'], $profile);

        return back()->with('forum_ok', __('forum_common.attachment_saved'));
    }

    private function visible(ForumProfile $profile, int $id): ForumAttachment
    {
        $attachment = ForumAttachment::query()->with(['thread', 'post'])->find($id);
        abort_unless($attachment && ForumAttachmentDownloads::isVisible($attachment, $profile), 404);

        return $attachment;
    }
}
