<?php

namespace Jalen\FilamentTheme\Ai\Support;

use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Ai\AiContentService;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use RuntimeException;
use Throwable;

final class AiTextActions
{
    /**
     * @param  list<string>  $modes  generate|rewrite|translate|seo
     * @param  array{fieldKind?: string, titleField?: string, contentField?: string, seoTitleField?: string, seoDescriptionField?: string}  $options
     */
    public static function attach(Field $field, array $modes = ['generate', 'rewrite', 'translate'], array $options = []): Field
    {
        $actions = [];

        foreach ($modes as $mode) {
            $actions[] = match ($mode) {
                'generate' => self::generateAction($field, $options),
                'rewrite' => self::rewriteAction($field),
                'translate' => self::translateAction($field),
                'seo' => self::seoAction($options),
                default => null,
            };
        }

        return $field->hintActions(array_values(array_filter($actions)));
    }

    /**
     * @param  array{fieldKind?: string}  $options
     */
    private static function generateAction(Field $field, array $options): Action
    {
        $name = $field->getName();
        $actionKey = str_replace(['.', ' '], '_', (string) $name);
        $fieldKind = $options['fieldKind'] ?? self::guessFieldKind((string) $name);

        return Action::make('ai_generate_'.$actionKey)
            ->label(__('jalen-filament-theme::foundation.ai.actions.generate'))
            ->icon(Heroicon::OutlinedSparkles)
            ->link()
            ->disabled(fn (): bool => ! self::canUse())
            ->tooltip(fn (): ?string => self::disabledReason())
            ->modalHeading(__('jalen-filament-theme::foundation.ai.modals.generate_heading'))
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel(__('jalen-filament-theme::foundation.ai.actions.apply'))
            ->schema([
                Textarea::make('brief')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.brief'))
                    ->required()
                    ->rows(3),
                Textarea::make('result')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.preview'))
                    ->rows(8)
                    ->helperText(__('jalen-filament-theme::foundation.ai.fields.preview_help')),
            ])
            ->extraModalFooterActions(fn (Action $action): array => [
                Action::make('run_generate')
                    ->label(__('jalen-filament-theme::foundation.ai.actions.run'))
                    ->color('gray')
                    ->action(function (Get $get, Set $set) use ($fieldKind): void {
                        try {
                            $text = app(AiContentService::class)->generate($fieldKind, (string) $get('brief'));
                            $set('result', $text);
                            self::successToast(__('jalen-filament-theme::foundation.ai.toast.generated'));
                        } catch (Throwable $e) {
                            self::errorToast($e);
                        }
                    }),
            ])
            ->action(function (array $data, Set $set) use ($name): void {
                if (blank($data['result'] ?? null)) {
                    self::errorToast(new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.need_preview')));

                    return;
                }

                $set($name, $data['result']);
                self::successToast(__('jalen-filament-theme::foundation.ai.toast.applied'));
            });
    }

    private static function rewriteAction(Field $field): Action
    {
        $name = $field->getName();
        $actionKey = str_replace(['.', ' '], '_', (string) $name);

        return Action::make('ai_rewrite_'.$actionKey)
            ->label(__('jalen-filament-theme::foundation.ai.actions.rewrite'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->link()
            ->disabled(fn (): bool => ! self::canUse())
            ->tooltip(fn (): ?string => self::disabledReason())
            ->modalHeading(__('jalen-filament-theme::foundation.ai.modals.rewrite_heading'))
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel(__('jalen-filament-theme::foundation.ai.actions.apply'))
            ->fillForm(function (Get $get) use ($name): array {
                return [
                    'source' => (string) ($get($name) ?? ''),
                    'extra' => '',
                    'result' => '',
                ];
            })
            ->schema([
                Textarea::make('source')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.source'))
                    ->rows(4)
                    ->disabled()
                    ->dehydrated(),
                Textarea::make('extra')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.extra'))
                    ->rows(2),
                Textarea::make('result')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.preview'))
                    ->rows(8)
                    ->helperText(__('jalen-filament-theme::foundation.ai.fields.preview_help')),
            ])
            ->extraModalFooterActions(fn (): array => [
                Action::make('run_rewrite')
                    ->label(__('jalen-filament-theme::foundation.ai.actions.run'))
                    ->color('gray')
                    ->action(function (Get $get, Set $set): void {
                        try {
                            $text = app(AiContentService::class)->rewrite(
                                (string) $get('source'),
                                (string) ($get('extra') ?? ''),
                            );
                            $set('result', $text);
                            self::successToast(__('jalen-filament-theme::foundation.ai.toast.rewritten'));
                        } catch (Throwable $e) {
                            self::errorToast($e);
                        }
                    }),
            ])
            ->action(function (array $data, Set $set) use ($name): void {
                if (blank($data['result'] ?? null)) {
                    self::errorToast(new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.need_preview')));

                    return;
                }

                $set($name, $data['result']);
                self::successToast(__('jalen-filament-theme::foundation.ai.toast.applied'));
            });
    }

    private static function translateAction(Field $field): Action
    {
        $name = $field->getName();
        $actionKey = str_replace(['.', ' '], '_', (string) $name);

        return Action::make('ai_translate_'.$actionKey)
            ->label(__('jalen-filament-theme::foundation.ai.actions.translate'))
            ->icon(Heroicon::OutlinedLanguage)
            ->link()
            ->disabled(fn (): bool => ! self::canUse())
            ->tooltip(fn (): ?string => self::disabledReason())
            ->modalHeading(__('jalen-filament-theme::foundation.ai.modals.translate_heading'))
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel(__('jalen-filament-theme::foundation.ai.actions.apply'))
            ->fillForm(function (Get $get) use ($name): array {
                return [
                    'source' => (string) ($get($name) ?? ''),
                    'locale' => 'en',
                    'extra' => '',
                    'result' => '',
                ];
            })
            ->schema([
                Textarea::make('source')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.source'))
                    ->rows(4)
                    ->disabled()
                    ->dehydrated(),
                Select::make('locale')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.target_locale'))
                    ->options(self::localeOptions())
                    ->required(),
                Textarea::make('extra')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.extra'))
                    ->rows(2),
                Textarea::make('result')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.preview'))
                    ->rows(8)
                    ->helperText(__('jalen-filament-theme::foundation.ai.fields.preview_help')),
            ])
            ->extraModalFooterActions(fn (): array => [
                Action::make('run_translate')
                    ->label(__('jalen-filament-theme::foundation.ai.actions.run'))
                    ->color('gray')
                    ->action(function (Get $get, Set $set): void {
                        try {
                            $text = app(AiContentService::class)->translate(
                                (string) $get('source'),
                                (string) $get('locale'),
                                (string) ($get('extra') ?? ''),
                            );
                            $set('result', $text);
                            self::successToast(__('jalen-filament-theme::foundation.ai.toast.translated'));
                        } catch (Throwable $e) {
                            self::errorToast($e);
                        }
                    }),
            ])
            ->action(function (array $data, Set $set) use ($name): void {
                if (blank($data['result'] ?? null)) {
                    self::errorToast(new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.need_preview')));

                    return;
                }

                $set($name, $data['result']);
                self::successToast(__('jalen-filament-theme::foundation.ai.toast.applied'));
            });
    }

    /**
     * @param  array{titleField?: string, contentField?: string, seoTitleField?: string, seoDescriptionField?: string}  $options
     */
    private static function seoAction(array $options): Action
    {
        $titleField = $options['titleField'] ?? 'title';
        $contentField = $options['contentField'] ?? 'content';
        $seoTitleField = $options['seoTitleField'] ?? 'seo_title';
        $seoDescriptionField = $options['seoDescriptionField'] ?? 'seo_description';

        return Action::make('ai_seo_'.str_replace(['.', ' '], '_', (string) $seoTitleField))
            ->label(__('jalen-filament-theme::foundation.ai.actions.seo'))
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->link()
            ->disabled(fn (): bool => ! self::canUse())
            ->tooltip(fn (): ?string => self::disabledReason())
            ->modalHeading(__('jalen-filament-theme::foundation.ai.modals.seo_heading'))
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel(__('jalen-filament-theme::foundation.ai.actions.apply'))
            ->fillForm(function (Get $get) use ($titleField, $contentField): array {
                return [
                    'title' => (string) ($get($titleField) ?? ''),
                    'content' => mb_substr(strip_tags((string) ($get($contentField) ?? '')), 0, 2000),
                    'seo_title' => '',
                    'seo_description' => '',
                ];
            })
            ->schema([
                TextInput::make('title')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.source_title'))
                    ->disabled()
                    ->dehydrated(),
                Textarea::make('content')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.source_content'))
                    ->rows(3)
                    ->disabled()
                    ->dehydrated(),
                TextInput::make('seo_title')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.seo_title'))
                    ->maxLength(60),
                Textarea::make('seo_description')
                    ->label(__('jalen-filament-theme::foundation.ai.fields.seo_description'))
                    ->rows(3)
                    ->maxLength(160),
            ])
            ->extraModalFooterActions(fn (): array => [
                Action::make('run_seo')
                    ->label(__('jalen-filament-theme::foundation.ai.actions.run'))
                    ->color('gray')
                    ->action(function (Get $get, Set $set): void {
                        try {
                            $seo = app(AiContentService::class)->seo(
                                (string) $get('title'),
                                (string) $get('content'),
                            );
                            $set('seo_title', $seo['seo_title']);
                            $set('seo_description', $seo['seo_description']);
                            self::successToast(__('jalen-filament-theme::foundation.ai.toast.seo'));
                        } catch (Throwable $e) {
                            self::errorToast($e);
                        }
                    }),
            ])
            ->action(function (array $data, Set $set) use ($seoTitleField, $seoDescriptionField): void {
                if (blank($data['seo_title'] ?? null) && blank($data['seo_description'] ?? null)) {
                    self::errorToast(new RuntimeException(__('jalen-filament-theme::foundation.ai.errors.need_preview')));

                    return;
                }

                $set($seoTitleField, $data['seo_title'] ?? '');
                $set($seoDescriptionField, $data['seo_description'] ?? '');
                self::successToast(__('jalen-filament-theme::foundation.ai.toast.applied'));
            });
    }

    public static function canUse(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser
            && $user->hasPermission('ai.use')
            && AiSetting::current()->isReady();
    }

    public static function disabledReason(): ?string
    {
        if (self::canUse()) {
            return null;
        }

        $user = FoundationConfig::authUser();
        if (! $user instanceof AdminUser || ! $user->hasPermission('ai.use')) {
            return __('jalen-filament-theme::foundation.ai.errors.forbidden');
        }

        return __('jalen-filament-theme::foundation.ai.errors.not_ready');
    }

    /** @return array<string, string> */
    private static function localeOptions(): array
    {
        return [
            'zh_CN' => '简体中文',
            'en' => 'English',
            'ja' => '日本語',
            'ko' => '한국어',
            'es' => 'Español',
            'fr' => 'Français',
            'de' => 'Deutsch',
        ];
    }

    private static function guessFieldKind(string $name): string
    {
        return match (true) {
            str_contains($name, 'title') => 'title',
            str_contains($name, 'content'), str_contains($name, 'body') => 'body',
            str_contains($name, 'note') => 'note',
            default => 'text',
        };
    }

    private static function successToast(string $title): void
    {
        Notification::make()->title($title)->success()->send();
    }

    private static function errorToast(Throwable $e): void
    {
        Notification::make()
            ->title(__('jalen-filament-theme::foundation.ai.toast.failed'))
            ->body(mb_substr($e->getMessage(), 0, 300))
            ->danger()
            ->send();
    }
}
