<?php

declare(strict_types=1);

namespace App\Support\Cms;

use App\Models\Cms\CmsInquiry;
use App\Support\FrontNotify;
use App\Support\Shared\BusinessEventLogger;

final class CmsInquiryService
{
    /** @param  array<string, mixed>  $validated */
    public static function submit(array $validated, ?string $ip): CmsInquiry
    {
        $source = in_array($validated['source'] ?? '', ['contact', 'careers'], true)
            ? (string) $validated['source']
            : 'contact';
        unset($validated['source']);

        $inquiry = CmsInquiry::query()->create([
            ...$validated,
            'status' => 'new',
            'source' => $source,
            'ip' => $ip,
        ]);

        FrontNotify::inquiry(
            (string) $validated['name'],
            isset($validated['email']) ? (string) $validated['email'] : null,
            isset($validated['phone']) ? (string) $validated['phone'] : null,
            isset($validated['subject']) ? (string) $validated['subject'] : null,
            (string) $validated['message'],
            $source,
            $inquiry,
        );

        BusinessEventLogger::record('cms', 'inquiry.submitted', [
            'inquiry_id' => (int) $inquiry->id,
            'source' => $source,
        ]);

        return $inquiry;
    }
}
