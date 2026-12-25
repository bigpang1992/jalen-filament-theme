<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Actions\Action;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\FormActions;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\JalenForm;
use Jalen\FilamentTheme\Foundation\Rules\StrongPassword;
use Jalen\FilamentTheme\Foundation\Support\AdminCredentials;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\Security\InitialPasswordGate;
use Jalen\FilamentTheme\Support\AdminUpload;
use Closure;
use SensitiveParameter;

/**
 * 当前管理员资料页：username 登录 + 头像；密码走 StrongPassword，依赖模型 hashed cast。
 */
class EditProfile extends BaseEditProfile
{
    protected static bool $isDiscovered = false;

    public static function getLabel(): string
    {
        return __('jalen-filament-theme::foundation.profile.label');
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    /**
     * 非 simple 时基类会 inlineLabel，全宽下标签与输入拉开过远；改为上下堆叠。
     */
    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->inlineLabel(false)
            ->model($this->getUser())
            ->operation('edit')
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return JalenForm::schema($schema, [
            JalenForm::fieldset((string) __('jalen-filament-theme::foundation.profile.section_basic'), [
                $this->getAvatarFormComponent(),
                $this->getNameFormComponent(),
                $this->getUsernameFormComponent(),
            ]),
            JalenForm::fieldset((string) __('jalen-filament-theme::foundation.profile.section_password'), [
                $this->getPasswordFormComponent()
                    ->helperText(fn (): string => $this->mustReplaceInitialPassword()
                        ? (string) __('jalen-filament-theme::foundation.profile.password_initial_hint')
                        : (string) __('jalen-filament-theme::foundation.profile.password_hint')),
                $this->getPasswordConfirmationFormComponent(),
                $this->getCurrentPasswordFormComponent(),
            ]),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return FormActions::create(
            $this->getCancelFormAction()
                ->icon(Heroicon::OutlinedXMark),
            $this->getSaveFormAction()
                ->label(__('filament-panels::auth/pages/edit-profile.form.actions.save.label'))
                ->icon(Heroicon::OutlinedCheck),
        );
    }

    protected function getAvatarFormComponent(): Component
    {
        return AdminUpload::applyImageLimits(
            ImageUpload::style(
                FileUpload::make('avatar')
                    ->label('头像')
                    ->disk('public')
                    ->directory('avatars/admin')
                    ->visibility('public')
                    ->nullable()
                    ->columnSpanFull(),
                ImageUpload::VARIANT_SQUARE
            ),
            2048
        );
    }

    protected function getNameFormComponent(): Component
    {
        return TextInput::make('name')
            ->label('姓名')
            ->required()
            ->maxLength(50)
            ->autofocus();
    }

    protected function getUsernameFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('用户名')
            ->required()
            ->maxLength(50)
            ->alphaDash()
            ->unique(ignoreRecord: true)
            ->helperText('用于登录，修改后需重新登录')
            ->live(debounce: 500);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('新密码')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->rule(new StrongPassword())
            ->rule(function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || $value === '') {
                    return;
                }

                if (hash_equals(AdminCredentials::INITIAL_PASSWORD, $value)) {
                    $fail('不能继续使用开箱初始口令，请设置新密码。');
                }
            })
            ->required(fn (): bool => $this->mustReplaceInitialPassword())
            ->autocomplete('new-password')
            ->dehydrated(fn (#[SensitiveParameter] $state): bool => filled($state))
            ->live(debounce: 500)
            ->same('passwordConfirmation');
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label('确认新密码')
            ->password()
            ->autocomplete('new-password')
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->visible(fn (Get $get): bool => filled($get('password')))
            ->dehydrated(false);
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        return TextInput::make('currentPassword')
            ->label('当前密码')
            ->password()
            ->autocomplete('current-password')
            ->currentPassword(guard: Filament::getAuthGuard())
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->visible(fn (Get $get): bool => filled($get('password'))
                || ($get('username') !== $this->getUser()->getAttributeValue('username')))
            ->dehydrated(false);
    }

    private function mustReplaceInitialPassword(): bool
    {
        if (! InitialPasswordGate::enforced()) {
            return false;
        }

        $user = $this->getUser();

        return $user instanceof AdminUser && InitialPasswordGate::pending($user);
    }
}
