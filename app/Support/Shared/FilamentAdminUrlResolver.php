<?php

declare(strict_types=1);

namespace App\Support\Shared;

use App\Contracts\AdminUrlResolver;
use App\Filament\Resources\Cms\Inquiries\InquiryResource;
use App\Filament\Resources\Forum\LatePayments\LatePaymentsResource;
use App\Filament\Resources\Landing\Leads\LeadResource;
use Throwable;

final class FilamentAdminUrlResolver implements AdminUrlResolver
{
    /** @var array<string, class-string> */
    private const RESOURCES = [
        'forum.late_payments' => LatePaymentsResource::class,
        'cms.inquiries' => InquiryResource::class,
        'landing.leads' => LeadResource::class,
    ];

    public function indexUrl(string $key): ?string
    {
        return $this->resolve($key, 'index');
    }

    public function viewUrl(string $key, mixed $record): ?string
    {
        if ($record === null) {
            return null;
        }

        return $this->resolve($key, 'view', ['record' => $record]);
    }

    /** @param  array<string, mixed>  $parameters */
    private function resolve(string $key, string $page, array $parameters = []): ?string
    {
        $resource = self::RESOURCES[$key] ?? (class_exists($key) ? $key : null);
        if (! is_string($resource) || ! method_exists($resource, 'getUrl')) {
            return null;
        }

        try {
            return $resource::getUrl($page, $parameters, panel: 'admin');
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
