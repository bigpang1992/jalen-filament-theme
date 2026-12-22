<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema as DbSchema;
use Jalen\FilamentTheme\Ai\AiContentService;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Jalen\FilamentTheme\Ai\Providers\AiProviderCatalog;
use Jalen\FilamentTheme\Ai\Support\AiEndpointGuard;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Models\AiUsageLog;
use Throwable;

class AiSettings extends Page
{
    use TranslatesAdminPageLabels;

    protected static string $adminLabelKey = 'ai_settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $slug = 'ai-settings';

    protected static ?int $navigationSort = 92;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'jalen-filament-theme::foundation.pages.ai-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser && $user->hasPermission('ai.manage');
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function mount(): void
    {
        $ai = AiSetting::current();
        $provider = (string) ($ai->provider ?: AiProviderCatalog::inferFromBaseUrl($ai->base_url));

        $this->form->fill([
            'enabled' => (bool) $ai->enabled,
            'provider' => $provider,
            'base_url' => $ai->base_url ?: config('jalen-ai.defaults.base_url'),
            'api_key' => '',
            'api_key_hint' => $ai->apiKeyHint(),
            'model' => $ai->model ?: config('jalen-ai.defaults.model'),
            'timeout' => (int) ($ai->timeout ?: config('jalen-ai.defaults.timeout', 60)),
            'tone' => $ai->tone ?: 'professional',
            'default_locale' => $ai->default_locale ?: 'zh_CN',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('jalen-filament-theme::foundation.ai.section_provider'))
                    ->description(__('jalen-filament-theme::foundation.ai.section_provider_help'))
                    ->compact()
                    ->columns(['md' => 2])
                    ->schema([
                        Toggle::make('enabled')
                            ->label(__('jalen-filament-theme::foundation.ai.fields.enabled'))
                            ->inline(false)
                            ->columnSpanFull(),
                        Select::make('provider')
                            ->label(__('jalen-filament-theme::foundation.ai.fields.provider'))
                            ->options(AiProviderCatalog::labels())
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if (! filled($state)) {
                                    return;
                                }

                                $meta = AiProviderCatalog::get($state);
                                if ($meta === null) {
                                    return;
                                }

                                if (filled($meta['base_url'] ?? null)) {
                                    $set('base_url', $meta['base_url']);
                                }

                                if (filled($meta['default_model'] ?? null)) {
                                    $set('model', $meta['default_model']);
                                }
                            })
                            ->helperText(fn (Get $get): ?string => AiProviderCatalog::get((string) $get('provider'))['hint'] ?? null)
                            ->columnSpanFull(),
                        TextInput::make('base_url')
                            ->label(__('jalen-filament-theme::foundation.ai.fields.base_url'))
                            ->required()
                            ->url()
                            ->maxLength(255)
                            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                $violation = AiEndpointGuard::violation((string) $value);

                                if ($violation !== null) {
                                    $fail($violation);
                                }
                            })
                            ->helperText(fn (Get $get): string => self::baseUrlHelp((string) $get('provider'))),
                        TextInput::make('model')
                            ->label(__('jalen-filament-theme::foundation.ai.fields.model'))
                            ->required()
                            ->maxLength(120)
                            ->datalist(fn (Get $get): array => AiProviderCatalog::modelsFor((string) $get('provider')))
                            ->helperText(function (Get $get): string {
                                $models = AiProviderCatalog::modelsFor((string) $get('provider'));
                                $hint = __('jalen-filament-theme::foundation.ai.fields.model_help');
                                if ($models === []) {
                                    return $hint;
                                }

                                return $hint.' '.__('jalen-filament-theme::foundation.ai.fields.model_suggestions', [
                                    'models' => implode(' / ', $models),
                                ]);
                            }),
                        TextInput::make('api_key')
                            ->label(__('jalen-filament-theme::foundation.ai.fields.api_key'))
                            ->password()
                            ->revealable()
                            ->maxLength(500)
                            ->helperText(fn (): string => filled($this->data['api_key_hint'] ?? null)
                                ? __('jalen-filament-theme::foundation.ai.fields.api_key_keep', ['hint' => $this->data['api_key_hint']])
                                : __('jalen-filament-theme::foundation.ai.fields.api_key_help')),
                        TextInput::make('timeout')
                            ->label(__('jalen-filament-theme::foundation.ai.fields.timeout'))
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(300)
                            ->required(),
                        Select::make('tone')
                            ->label(__('jalen-filament-theme::foundation.ai.fields.tone'))
                            ->options([
                                'professional' => __('jalen-filament-theme::foundation.ai.tones.professional'),
                                'friendly' => __('jalen-filament-theme::foundation.ai.tones.friendly'),
                                'concise' => __('jalen-filament-theme::foundation.ai.tones.concise'),
                            ])
                            ->required(),
                        Select::make('default_locale')
                            ->label(__('jalen-filament-theme::foundation.ai.fields.default_locale'))
                            ->options(function (): array {
                                $configured = config('jalen-ai.locale_options');
                                $options = is_array($configured) && $configured !== []
                                    ? $configured
                                    : [
                                        'zh_CN' => '简体中文',
                                        'en' => 'English',
                                    ];
                                $current = (string) ($this->data['default_locale'] ?? '');
                                if ($current !== '' && ! array_key_exists($current, $options)) {
                                    $options[$current] = $current;
                                }

                                return $options;
                            })
                            ->required(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $ai = AiSetting::query()->first() ?? new AiSetting();

        $provider = (string) ($data['provider'] ?? 'custom');
        $ai->enabled = (bool) ($data['enabled'] ?? false);
        $ai->provider = $provider;
        $ai->base_url = rtrim((string) ($data['base_url'] ?? ''), '/');
        $ai->model = (string) ($data['model'] ?? '');
        $ai->timeout = max(5, (int) ($data['timeout'] ?? 60));
        $ai->tone = (string) ($data['tone'] ?? 'professional');
        $ai->default_locale = (string) ($data['default_locale'] ?? 'zh_CN');

        if (filled($data['api_key'] ?? null)) {
            $ai->setApiKeyPlain((string) $data['api_key']);
        }

        $ai->save();
        AiSetting::forgetCurrent();

        $this->data['api_key'] = '';
        $this->data['api_key_hint'] = $ai->fresh()?->apiKeyHint() ?? $ai->apiKeyHint();

        Notification::make()
            ->title(__('jalen-filament-theme::foundation.ai.saved'))
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_connection')
                ->label(__('jalen-filament-theme::foundation.ai.actions.test'))
                ->icon(Heroicon::OutlinedSignal)
                ->color('gray')
                ->action(function (): void {
                    $this->save();

                    try {
                        $reply = app(AiContentService::class)->ping();
                        Notification::make()
                            ->title(__('jalen-filament-theme::foundation.ai.toast.test_ok'))
                            ->body(mb_substr($reply, 0, 120))
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title(__('jalen-filament-theme::foundation.ai.toast.test_fail'))
                            ->body(mb_substr($e->getMessage(), 0, 300))
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    /** @return array{calls: int, failed: int, input_chars: int, output_chars: int} 近 7 天 */
    public function usageSummary(): array
    {
        if (! DbSchema::hasTable('foundation_ai_usage_logs')) {
            return ['calls' => 0, 'failed' => 0, 'input_chars' => 0, 'output_chars' => 0];
        }

        $row = AiUsageLog::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('COUNT(*) AS calls, SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) AS failed, SUM(input_chars) AS input_chars, SUM(output_chars) AS output_chars')
            ->first();

        return [
            'calls' => (int) ($row->calls ?? 0),
            'failed' => (int) ($row->failed ?? 0),
            'input_chars' => (int) ($row->input_chars ?? 0),
            'output_chars' => (int) ($row->output_chars ?? 0),
        ];
    }

    /** @return Collection<int, AiUsageLog> */
    public function recentUsage(): Collection
    {
        if (! DbSchema::hasTable('foundation_ai_usage_logs')) {
            return collect();
        }

        return AiUsageLog::query()->latest('id')->limit(15)->get();
    }

    private static function baseUrlHelp(string $provider): string
    {
        $meta = AiProviderCatalog::get($provider);
        $docs = $meta['docs_url'] ?? null;
        $base = __('jalen-filament-theme::foundation.ai.fields.base_url_help');

        if (filled($docs)) {
            return $base.' '.__('jalen-filament-theme::foundation.ai.fields.provider_docs', ['url' => $docs]);
        }

        return $base;
    }
}
