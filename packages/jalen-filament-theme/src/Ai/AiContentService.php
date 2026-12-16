<?php

namespace Jalen\FilamentTheme\Ai;

use Illuminate\Support\Facades\RateLimiter;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Jalen\FilamentTheme\Ai\Prompts\ContentPrompts;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use RuntimeException;

final class AiContentService
{
    public function __construct(
        private readonly ?AiChatClient $chat = null,
    ) {}

    public function generate(string $fieldKind, string $brief, ?string $locale = null): string
    {
        $this->guard();

        return $this->chat()->chat(ContentPrompts::generate($fieldKind, $brief, $locale));
    }

    public function rewrite(string $source, string $extra = '', ?string $locale = null): string
    {
        $this->guard();

        if (blank($source)) {
            throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.empty_source'));
        }

        return $this->chat()->chat(ContentPrompts::rewrite($source, $extra, $locale));
    }

    /**
     * @return array{seo_title: string, seo_description: string}
     */
    public function seo(string $title, string $content, ?string $locale = null): array
    {
        $this->guard();

        if (blank($title) && blank($content)) {
            throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.empty_source'));
        }

        $raw = $this->chat()->chat(ContentPrompts::seo($title, $content, $locale));

        return ContentPrompts::parseSeoResponse($raw);
    }

    public function translate(string $source, string $targetLocale, string $extra = ''): string
    {
        $this->guard();

        if (blank($source)) {
            throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.empty_source'));
        }

        return $this->chat()->chat(ContentPrompts::translate($source, $targetLocale, $extra));
    }

    public function ping(): string
    {
        $this->guard(requireUsePermission: false);

        return $this->chat()->ping();
    }

    private function chat(): AiChatClient
    {
        return $this->chat ?? AiChatClient::fromCurrent();
    }

    private function guard(bool $requireUsePermission = true): void
    {
        $user = FoundationConfig::authUser();

        if ($requireUsePermission) {
            if (! $user || ! method_exists($user, 'hasPermission') || ! $user->hasPermission('ai.use')) {
                throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.forbidden'));
            }
        } elseif (! $user || ! method_exists($user, 'hasPermission') || ! $user->hasPermission('ai.manage')) {
            throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.forbidden'));
        }

        if (! AiSetting::current()->isReady()) {
            throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.not_ready'));
        }

        $limit = max(1, (int) config('jalen-ai.rate_limit_per_minute', 20));
        $key = 'ai-admin:'.($user?->getAuthIdentifier() ?? 'guest');

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.rate_limited'));
        }

        RateLimiter::hit($key, 60);
    }
}
