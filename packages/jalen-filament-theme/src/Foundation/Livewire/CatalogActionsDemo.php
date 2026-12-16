<?php

namespace Jalen\FilamentTheme\Foundation\Livewire;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Jalen\FilamentTheme\Buttons;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * 组件库：真实 Filament Action / Notification / Modal / SlideOver。
 */
final class CatalogActionsDemo extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    /** @param  \Filament\Schemas\Schema  $schema */
    public function defaultForm(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        return $schema;
    }

    #[Locked]
    public string $demo = 'btn-primary';

    public function render(): View
    {
        return view('jalen-filament-theme::foundation.livewire.catalog-actions-demo');
    }

    public function primaryAction(): Action
    {
        return Buttons::primary(
            Action::make('primaryDemo')
                ->label('保存')
                ->action(fn () => Notification::make()->title('已保存')->success()->send()),
        );
    }

    public function secondaryAction(): Action
    {
        return Buttons::secondary(
            Action::make('secondaryDemo')
                ->label('取消')
                ->action(fn () => null),
        );
    }

    public function warningAction(): Action
    {
        return Buttons::warning(
            Action::make('warningDemo')
                ->label('留意')
                ->action(fn () => Notification::make()->title('请确认后再继续')->warning()->send()),
        );
    }

    public function dangerAction(): Action
    {
        return Buttons::danger(
            Action::make('dangerDemo')
                ->label('删除')
                ->requiresConfirmation()
                ->action(fn () => Notification::make()->title('已删除')->danger()->send()),
        );
    }

    public function successAction(): Action
    {
        return Buttons::success(
            Action::make('successDemo')
                ->label('通过')
                ->action(fn () => Notification::make()->title('审核通过')->success()->send()),
        );
    }

    public function outlineAction(): Action
    {
        return Buttons::outline(
            Action::make('outlineDemo')
                ->label('刷新')
                ->action(fn () => Notification::make()->title('已刷新')->info()->send()),
        );
    }

    public function iconAction(): Action
    {
        return Buttons::icon(
            Action::make('iconDemo')
                ->icon('heroicon-o-pencil-square')
                ->label('编辑')
                ->action(fn () => Notification::make()->title('打开编辑')->info()->send()),
        );
    }

    public function toastAction(): Action
    {
        return Action::make('toastDemo')
            ->label('发送通知')
            ->action(function (): void {
                Notification::make()->title('保存成功')->success()->send();
                Notification::make()->title('请完善必填项')->warning()->send();
                Notification::make()->title('操作失败，请重试')->danger()->send();
            });
    }

    public function modalAction(): Action
    {
        return Action::make('modalDemo')
            ->label('打开弹窗')
            ->modalHeading('确认操作')
            ->modalDescription('Soft 大圆角 Modal 示意。')
            ->modalWidth(Width::Medium)
            ->form([
                TextInput::make('reason')->label('原因')->placeholder('可选'),
            ])
            ->action(fn () => Notification::make()->title('已确认')->success()->send());
    }

    public function slideOverAction(): Action
    {
        return Action::make('slideOverDemo')
            ->label('打开抽屉')
            ->slideOver()
            ->modalHeading('详情抽屉')
            ->modalWidth(Width::Large)
            ->form([
                TextInput::make('title')->label('标题')->default('示例记录'),
            ])
            ->action(fn () => Notification::make()->title('已关闭抽屉')->info()->send());
    }
}
