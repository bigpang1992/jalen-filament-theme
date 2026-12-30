<?php

declare(strict_types=1);

namespace App\Support\Landing;

use App\Models\Landing\LandingLead;
use App\Models\Landing\LandingPage;
use App\Support\FrontNotify;
use App\Support\Shared\BusinessEventLogger;

final class LandingLeadService
{
    /** @param  array<string, mixed>  $validated */
    public static function submit(LandingPage $page, array $validated, ?string $ip): LandingLead
    {
        $lead = LandingLead::query()->create([
            ...$validated,
            'landing_page_id' => $page->id,
            'status' => 'new',
            'ip' => $ip,
        ]);

        $pageEmail = filled($page->notify_email ?? null) ? (string) $page->notify_email : null;
        FrontNotify::lead(
            (string) $validated['name'],
            isset($validated['email']) ? (string) $validated['email'] : null,
            isset($validated['phone']) ? (string) $validated['phone'] : null,
            isset($validated['message']) ? (string) $validated['message'] : null,
            $page->slug,
            $pageEmail,
            $lead,
        );

        BusinessEventLogger::record('landing', 'lead.submitted', [
            'lead_id' => (int) $lead->id,
            'page_id' => (int) $page->id,
            'slug' => $page->slug,
        ]);

        return $lead;
    }
}
