<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\UrlRedirect;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

final class UrlRedirectPolicy
{
    public function viewAny(mixed $user): bool
    {
        return $this->canManage($user);
    }

    public function view(mixed $user, UrlRedirect $redirect): bool
    {
        return $this->canManage($user);
    }

    public function create(mixed $user): bool
    {
        return $this->canManage($user);
    }

    public function update(mixed $user, UrlRedirect $redirect): bool
    {
        return $this->canManage($user);
    }

    public function delete(mixed $user, UrlRedirect $redirect): bool
    {
        return $this->canManage($user);
    }

    public function deleteAny(mixed $user): bool
    {
        return $this->canManage($user);
    }

    private function canManage(mixed $user): bool
    {
        return $user instanceof AdminUser
            && ($user->isSuperAdmin() || $user->hasPermission('settings.manage'));
    }
}
