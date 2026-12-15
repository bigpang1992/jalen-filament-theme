<?php

namespace Jalen\FilamentTheme\Security;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Request;

/**
 * 将 Laravel 认证事件写入 AuditLogger（仅 admin guard 默认关注）。
 */
final class LogAuthenticationEvents
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Request $request,
    ) {}

    public function handleLogin(Login $event): void
    {
        if ($event->guard !== 'admin') {
            return;
        }

        $identifier = null;
        $user = $event->user;
        if (is_object($user)) {
            $identifier = (string) ($user->username ?? $user->email ?? $user->getAuthIdentifier());
        }

        $this->audit->loginSucceeded($this->request, $event->guard, $identifier);
    }

    public function handleFailed(Failed $event): void
    {
        if ($event->guard !== 'admin') {
            return;
        }

        $credentials = $event->credentials;
        $identifier = (string) ($credentials['username'] ?? $credentials['email'] ?? '');

        $this->audit->loginFailed($this->request, $event->guard, $identifier !== '' ? $identifier : null);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->guard !== 'admin') {
            return;
        }

        $this->audit->logout($this->request, $event->guard);
    }
}
