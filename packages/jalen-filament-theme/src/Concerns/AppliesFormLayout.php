<?php

namespace Jalen\FilamentTheme\Concerns;

use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Jalen\FilamentTheme\FormLayout;

trait AppliesFormLayout
{
    /**
     * 把 column / row / tab / block 应用到 Schema（扁平 components 或已由 JalenForm 组装好的结构）。
     *
     * @param  array<int, mixed>  $components
     */
    public static function applyFormLayout(Schema $schema, FormLayout|string $layout, array $components): Schema
    {
        $mode = $layout instanceof FormLayout
            ? $layout
            : (FormLayout::tryFrom((string) $layout) ?? FormLayout::Block);

        $class = 'jalen-form jalen-form--'.$mode->value;

        return match ($mode) {
            FormLayout::Row => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components($components),

            FormLayout::Column => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components(self::wrapAsColumns($components)),

            FormLayout::Tab => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components(self::wrapAsTabs($components)),

            FormLayout::Block => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components(self::wrapAsBlocks($components)),

            FormLayout::Wizard => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components($components),
        };
    }

    /**
     * @param  array<int, mixed>  $components
     * @return array<int, mixed>
     */
    private static function wrapAsColumns(array $components): array
    {
        if (self::alreadyHasGrid($components)) {
            return $components;
        }

        $count = max(1, count($components));
        $span = max(1, intdiv(12, $count));

        return [
            Grid::make(12)
                ->extraAttributes(['class' => 'jalen-form-grid jalen-form-grid--column'])
                ->schema(array_map(
                    function (mixed $component) use ($span): mixed {
                        if ($component instanceof Component) {
                            return $component->columnSpan($span);
                        }

                        return Group::make([$component])->columnSpan($span);
                    },
                    $components,
                )),
        ];
    }

    /**
     * @param  array<int, mixed>  $components
     * @return array<int, mixed>
     */
    private static function wrapAsTabs(array $components): array
    {
        if (count($components) === 1 && $components[0] instanceof Tabs) {
            return $components;
        }

        $tabs = [];
        foreach ($components as $index => $component) {
            if ($component instanceof Tab) {
                $tabs[] = $component;

                continue;
            }

            if ($component instanceof Section) {
                $heading = $component->getHeading();
                $label = is_string($heading) && $heading !== ''
                    ? $heading
                    : '分区 '.($index + 1);
                $tabs[] = Tab::make($label)->schema([$component->compact()]);

                continue;
            }

            $tabs[] = Tab::make('分区 '.($index + 1))->schema(
                is_array($component) ? $component : [$component]
            );
        }

        return [
            Tabs::make('jalen_form_tabs')
                ->persistTabInQueryString('jalen_tab')
                ->contained(false)
                ->extraAttributes(['class' => 'jalen-form-tabs'])
                ->tabs($tabs),
        ];
    }

    /**
     * @param  array<int, mixed>  $components
     * @return array<int, mixed>
     */
    private static function wrapAsBlocks(array $components): array
    {
        if (self::alreadyHasGrid($components) || self::allSections($components)) {
            return $components;
        }

        return [
            Section::make()
                ->compact()
                ->schema($components)
                ->extraAttributes(['class' => 'jalen-form-block']),
        ];
    }

    /**
     * @param  array<int, mixed>  $components
     */
    private static function alreadyHasGrid(array $components): bool
    {
        return count($components) === 1 && $components[0] instanceof Grid;
    }

    /**
     * @param  array<int, mixed>  $components
     */
    private static function allSections(array $components): bool
    {
        if ($components === []) {
            return false;
        }

        foreach ($components as $component) {
            if (! $component instanceof Section) {
                return false;
            }
        }

        return true;
    }
}
