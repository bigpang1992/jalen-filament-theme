<?php

namespace App\Support;

use App\Mail\FrontLeadNotice;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Throwable;

/**
 * 官网留言 / 落地页线索。
 * 发信读站点设置：notify_enabled、notify_email（空则用站点 email）；
 * 落地页可传本页 notify_email 覆盖。后台铃铛通知与邮件开关无关。
 */
final class FrontNotify
{
    public static function inquiry(string $name, ?string $email, ?string $phone, ?string $subject, string $message, string $source, mixed $record = null): void
    {
        self::notifyAdmins(
            'cms_inquiries.view',
            (string) __('admin.cms.notify_inquiry', ['name' => $name]),
            $message,
            self::filamentUrl(\App\Filament\Resources\Cms\Inquiries\InquiryResource::class, $record),
        );
        self::send('留言', $name, $email, $phone, $subject, $message, $source);
    }

    public static function lead(string $name, ?string $email, ?string $phone, ?string $message, string $source, ?string $pageEmail = null, mixed $record = null): void
    {
        self::notifyAdmins(
            'landing_leads.view',
            (string) __('admin.landing.notify_lead', ['name' => $name]),
            (string) $message,
            self::filamentUrl(\App\Filament\Resources\Landing\Leads\LeadResource::class, $record),
        );
        self::send('线索', $name, $email, $phone, null, (string) $message, $source, $pageEmail);
    }

    private static function send(
        string $kindLabel,
        string $name,
        ?string $email,
        ?string $phone,
        ?string $subject,
        string $message,
        string $source,
        ?string $overrideEmail = null,
    ): void {
        $to = self::recipient($overrideEmail);
        if ($to === null) {
            return;
        }

        Mail::to($to)->queue(new FrontLeadNotice(
            kindLabel: $kindLabel,
            leadName: $name,
            leadEmail: (string) $email,
            leadPhone: (string) $phone,
            leadSubject: (string) $subject,
            leadMessage: $message,
            source: $source,
        ));
    }

    public static function recipient(?string $overrideEmail = null): ?string
    {
        $site = SiteSetting::current();
        if (array_key_exists('notify_enabled', $site->getAttributes()) && ! $site->notify_enabled) {
            return null;
        }

        $override = trim((string) $overrideEmail);
        $email = $override !== '' ? $override : trim((string) ($site->notify_email ?: $site->email));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    public static function notifyAdmins(string $permission, string $title, string $body, ?string $url): void
    {
        try {
            $users = AdminUser::query()
                ->whereHas('roles', function ($query) use ($permission): void {
                    $query->where('slug', 'administrator')
                        ->orWhereHas('permissions', fn ($inner) => $inner->where('slug', $permission));
                })
                ->get();
            if ($users->isEmpty()) {
                $users = AdminUser::query()
                    ->whereHas('roles', fn ($query) => $query->where('slug', 'administrator'))
                    ->get();
            }
            if ($users->isEmpty()) {
                Log::warning('front.notify.no_admin_recipient', [
                    'permission' => $permission,
                ]);

                return;
            }

            $notification = Notification::make()
                ->title($title)
                ->body(Str::limit(trim($body), 140));
            if (is_string($url) && $url !== '') {
                $notification->actions([
                    Action::make('open')->label((string) __('admin.cms.open_record'))->url($url),
                ]);
            }
            $notification->sendToDatabase($users);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private static function filamentUrl(string $resource, mixed $record): ?string
    {
        if ($record === null || ! class_exists($resource) || ! method_exists($resource, 'getUrl')) {
            return null;
        }

        try {
            return $resource::getUrl('view', ['record' => $record], panel: 'admin');
        } catch (Throwable) {
            return null;
        }
    }
}
