<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

/**
 * 后台仪表盘（Foundation 简化版：无业务统计卡片）。
 */
class Dashboard extends BaseDashboard
{
  use TranslatesAdminPageLabels;

  protected static string $adminLabelKey = 'dashboard';

  protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

  protected static bool $shouldRegisterNavigation = false;

  protected string $view = 'jalen-filament-theme::foundation.pages.dashboard';

  /** @var array<string, mixed> */
  public array $stats = [];

  public function mount(): void
  {
    $user = FoundationConfig::authUser();
    $name = $user instanceof AdminUser ? $user->getFilamentName() : __('jalen-filament-theme::foundation.dash.admin_fallback');

    $this->stats = [
      'admin_name' => $name,
      'placeholder_kpis' => [
        ['label' => __('jalen-filament-theme::foundation.dash.placeholder_users'), 'value' => '—'],
        ['label' => __('jalen-filament-theme::foundation.dash.placeholder_sessions'), 'value' => '—'],
        ['label' => __('jalen-filament-theme::foundation.dash.placeholder_tasks'), 'value' => '—'],
      ],
    ];
  }
}