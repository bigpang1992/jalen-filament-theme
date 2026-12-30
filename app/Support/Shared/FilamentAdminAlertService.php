<?php

declare(strict_types=1);

namespace App\Support\Shared;

use App\Contracts\AdminAlertPort;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Throwable;

final class FilamentAdminAlertService implements AdminAlertPort
{
    public function notifyAdmins(string $permission, string $title, string $body, ?string $url = null): void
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
}
