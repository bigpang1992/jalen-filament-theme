<?php

namespace Jalen\FilamentTheme\Auth\Pages;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Jalen\FilamentTheme\Security\AuditLogger;
use Jalen\FilamentTheme\Security\LoginCaptchaGate;
use Jalen\FilamentTheme\Support\FilamentValidation;
use Jalen\FilamentTheme\Support\Security;
use SensitiveParameter;

/**
 * 后台 username 登录 + 首次密码失败后图形验证码（mews/captcha）。
 */
abstract class UsernameLogin extends BaseLogin
{
    private const SESSION_CAPTCHA_REQUIRED = 'admin_login.captcha_required';

    public bool $captchaRequired = false;

    public string $captchaSrc = '';

    public function mount(): void
    {
        parent::mount();

        if (config('captcha.disable', false)) {
            return;
        }

        $this->captchaRequired = (bool) session()->get(self::SESSION_CAPTCHA_REQUIRED, false)
            || LoginCaptchaGate::required(Security::clientIp(request()));

        if ($this->captchaRequired) {
            $this->refreshCaptcha();
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getUsernameFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getCaptchaFormComponent(),
            $this->getRememberFormComponent(),
        ]);
    }

    public function authenticate(): ?LoginResponse
    {
        $request = request();
        $username = strtolower(trim((string) ($this->data['username'] ?? '')));
        $ip = Security::clientIp($request);

        // MFA 第二步：口令与验证码已在第一步校验过，Filament 自带按用户限流
        if ($this->isSubmittingMultiFactorChallenge()) {
            return $this->completeLogin(parent::authenticate(), $ip, $username);
        }

        // 每分钟双维度（对齐 RateLimiter::for('admin-login')）
        $ipLimit = max(1, (int) config('security.limits.admin_login_ip_per_minute', 5));
        $userLimit = max(1, (int) config('security.limits.admin_login_user_per_minute', 10));
        $ipKey = 'admin-login-ip:'.$ip;
        $userKey = 'admin-login-user:'.sha1($username);

        if (RateLimiter::tooManyAttempts($ipKey, $ipLimit) || RateLimiter::tooManyAttempts($userKey, $userLimit)) {
            app(AuditLogger::class)->throttled($request, 'admin-login');
            $seconds = max(
                RateLimiter::availableIn($ipKey),
                RateLimiter::availableIn($userKey),
            );

            Notification::make()
                ->title(__('jalen-filament-theme::foundation.auth.throttle_title'))
                ->body(__('jalen-filament-theme::foundation.auth.throttle_body', ['seconds' => $seconds]))
                ->danger()
                ->send();

            return null;
        }

        RateLimiter::hit($ipKey, 60);
        RateLimiter::hit($userKey, 60);

        // 5 分钟累计失败（触发验证码 / 长锁）
        $key = 'admin-login-attempt:'.sha1($ip.'|'.$username);
        $max = max(1, (int) config('security.limits.login', 6));

        if (RateLimiter::tooManyAttempts($key, $max)) {
            app(AuditLogger::class)->throttled($request, 'admin-login-attempt');
            $seconds = RateLimiter::availableIn($key);

            Notification::make()
                ->title(__('jalen-filament-theme::foundation.auth.throttle_title'))
                ->body(__('jalen-filament-theme::foundation.auth.throttle_body', ['seconds' => $seconds]))
                ->danger()
                ->send();

            return null;
        }

        RateLimiter::hit($key, 300);

        if (! $this->captchaRequired && LoginCaptchaGate::required($ip, $username)) {
            $this->markCaptchaRequired();
        }

        if ($this->captchaRequired && ! $this->validateCaptcha()) {
            return null;
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            if (LoginCaptchaGate::enabled()) {
                LoginCaptchaGate::flag($ip, $username);
                $this->markCaptchaRequired();
            }

            throw $exception;
        }

        if ($response !== null) {
            RateLimiter::clear($key);
        }

        return $this->completeLogin($response, $ip, $username);
    }

    private function completeLogin(?LoginResponse $response, string $ip, string $username): ?LoginResponse
    {
        if ($response !== null) {
            LoginCaptchaGate::clear($ip, $username);
            session()->forget(self::SESSION_CAPTCHA_REQUIRED);
            $this->captchaRequired = false;
        }

        return $response;
    }

    public function refreshCaptcha(): void
    {
        $this->captchaSrc = captcha_src('admin');
    }

    private function validateCaptcha(): bool
    {
        $value = trim((string) ($this->data['captcha'] ?? ''));

        if ($value !== '' && captcha_check($value)) {
            return true;
        }

        $this->refreshCaptcha();

        FilamentValidation::failField('captcha', __('jalen-filament-theme::foundation.auth.captcha_invalid'));
    }

    private function markCaptchaRequired(): void
    {
        session()->put(self::SESSION_CAPTCHA_REQUIRED, true);
        $this->captchaRequired = true;
        $this->refreshCaptcha();
    }

    protected function getUsernameFormComponent(): Component
    {
        return TextInput::make('username')
            ->label(__('jalen-filament-theme::foundation.auth.username'))
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCaptchaFormComponent(): Component
    {
        return TextInput::make('captcha')
            ->label(__('jalen-filament-theme::foundation.auth.captcha'))
            ->required(fn (): bool => $this->captchaRequired)
            ->visible(fn (): bool => $this->captchaRequired)
            ->autocomplete('off')
            ->maxLength(8)
            ->extraInputAttributes(['inputmode' => 'text'])
            ->hint(fn (): HtmlString => new HtmlString(
                '<img src="'.e($this->captchaSrc).'" alt="'.e(__('jalen-filament-theme::foundation.auth.captcha_alt')).'" class="auth-captcha-img" wire:click="refreshCaptcha" title="'.e(__('jalen-filament-theme::foundation.auth.captcha_title')).'">'
            ));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'username' => $data['username'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        FilamentValidation::failField(
            'username',
            __('filament-panels::auth/pages/login.messages.failed'),
        );
    }
}
