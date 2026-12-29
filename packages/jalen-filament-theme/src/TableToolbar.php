<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Jalen Style 列表工具栏（JL-TABLE-TOOLBAR）：对齐 Dcat Admin Grid Tools。
 *
 * Dcat 默认：新增（主色）+ 批量操作 + 刷新；可附导出 / 批量启停。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/toolbar/8093
 * @see ComponentCatalog::TABLE_TOOLBAR
 */
final class TableToolbar
{
    public const CSS_CLASS = 'jalen-table-toolbar';

    /**
     * Dcat「新增」：主色实心按钮，放在工具栏左侧（走 Buttons::primary）。
     */
    public static function createAction(?string $label = null): CreateAction
    {
        $action = Buttons::primary(
            CreateAction::make()
                ->icon(Heroicon::OutlinedPlus)
                ->extraAttributes([
                    'class' => 'jalen-toolbar-btn jalen-toolbar-btn--create',
                ], merge: true)
        );
        assert($action instanceof CreateAction);

        if ($label !== null && $label !== '') {
            $action->label($label);
        }

        return $action;
    }

    /**
     * Dcat 刷新：只重载表格数据，不清筛选 / 搜索（走 Buttons::outline）。
     */
    public static function refreshAction(): Action
    {
        return Buttons::outline(
            Action::make('jalenRefresh')
                ->label(__('jalen-filament-theme::toolbar.refresh'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->extraAttributes([
                    'class' => 'jalen-toolbar-btn jalen-toolbar-btn--refresh',
                    'title' => __('jalen-filament-theme::toolbar.refresh_list'),
                ], merge: true)
                ->action(function (mixed $livewire): void {
                    if (is_object($livewire) && method_exists($livewire, 'deselectAllTableRecords')) {
                        $livewire->deselectAllTableRecords();
                    }

                    if (is_object($livewire) && method_exists($livewire, 'flushCachedTableRecords')) {
                        $livewire->flushCachedTableRecords();
                    }
                })
        );
    }

    /**
     * CSV 导出当前筛选结果（最多 5000 行，本地运营够用）。
     *
     * @param  list<string>  $columns  必须显式给出列名，空列拒绝导出
     * @param  Closure(mixed): Builder|null  $queryUsing
     */
    public static function exportCsvAction(
        string $filename = 'export.csv',
        array $columns = [],
        ?Closure $queryUsing = null,
        string $label = '',
    ): Action {
        return Buttons::outline(
            Action::make('jalenExportCsv')
                ->label($label !== '' ? $label : __('jalen-filament-theme::toolbar.export'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->extraAttributes([
                    'class' => 'jalen-toolbar-btn jalen-toolbar-btn--export',
                    'title' => __('jalen-filament-theme::toolbar.export_csv'),
                ], merge: true)
                ->authorize(fn (mixed $livewire): bool => self::canExport($livewire))
                ->action(function (mixed $livewire) use ($filename, $columns, $queryUsing): StreamedResponse {
                abort_unless(self::canExport($livewire), 403);
                $query = null;

                if ($queryUsing instanceof Closure) {
                    $query = $queryUsing($livewire);
                } elseif (is_object($livewire) && method_exists($livewire, 'getFilteredTableQuery')) {
                    $query = $livewire->getFilteredTableQuery();
                }

                if (! $query instanceof Builder) {
                    Notification::make()->title(__('jalen-filament-theme::toolbar.missing_query'))->danger()->send();

                    return response()->streamDownload(static function (): void {}, $filename);
                }

                $relations = self::exportRelations($columns);
                if ($relations !== []) {
                    $query = (clone $query)->with($relations);
                }
                $headers = self::exportHeaders($columns);
                if ($headers === []) {
                    Notification::make()->title(__('jalen-filament-theme::toolbar.missing_columns'))->danger()->send();

                    return response()->streamDownload(static function (): void {}, $filename);
                }
                $query->orderBy($query->getModel()->getQualifiedKeyName());

                return response()->streamDownload(static function () use ($query, $headers): void {
                    $out = fopen('php://output', 'w');
                    if ($out === false) {
                        return;
                    }

                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, $headers);

                    // 分批 chunk（每批 500、上限 5000 行）并预加载关联，避免一次性水合全部模型
                    $written = 0;
                    $query->chunk(500, static function ($rows) use ($out, $headers, &$written): bool {
                        foreach ($rows as $row) {
                            $line = [];
                            foreach ($headers as $key) {
                                $value = data_get($row, $key);
                                if (is_array($value) || is_object($value)) {
                                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                                }
                                $line[] = $value;
                            }
                            fputcsv($out, $line);
                            $written++;
                        }

                        return $written < 5000;
                    });

                    fclose($out);
                }, $filename, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                ]);
                })
        );
    }

    /**
     * Excel 兼容导出（SpreadsheetML .xls，无需 PhpSpreadsheet）。
     *
     * @param  list<string>  $columns
     * @param  Closure(mixed): Builder|null  $queryUsing
     */
    public static function exportExcelAction(
        string $filename = 'export.xls',
        array $columns = [],
        ?Closure $queryUsing = null,
        string $label = '',
    ): Action {
        if (! str_ends_with(strtolower($filename), '.xls') && ! str_ends_with(strtolower($filename), '.xlsx')) {
            $filename .= '.xls';
        }

        return Buttons::outline(
            Action::make('jalenExportExcel')
                ->label($label !== '' ? $label : __('jalen-filament-theme::toolbar.export_excel'))
                ->icon(Heroicon::OutlinedTableCells)
                ->extraAttributes([
                    'class' => 'jalen-toolbar-btn jalen-toolbar-btn--export-excel',
                    'title' => __('jalen-filament-theme::toolbar.export_excel'),
                ], merge: true)
                ->authorize(fn (mixed $livewire): bool => self::canExport($livewire))
                ->action(function (mixed $livewire) use ($filename, $columns, $queryUsing): StreamedResponse {
                abort_unless(self::canExport($livewire), 403);
                $query = null;

                if ($queryUsing instanceof Closure) {
                    $query = $queryUsing($livewire);
                } elseif (is_object($livewire) && method_exists($livewire, 'getFilteredTableQuery')) {
                    $query = $livewire->getFilteredTableQuery();
                }

                if (! $query instanceof Builder) {
                    Notification::make()->title(__('jalen-filament-theme::toolbar.missing_query'))->danger()->send();

                    return response()->streamDownload(static function (): void {}, $filename);
                }

                $relations = self::exportRelations($columns);
                if ($relations !== []) {
                    $query = (clone $query)->with($relations);
                }
                $headers = self::exportHeaders($columns);
                if ($headers === []) {
                    Notification::make()->title(__('jalen-filament-theme::toolbar.missing_columns'))->danger()->send();

                    return response()->streamDownload(static function (): void {}, $filename);
                }
                $query->orderBy($query->getModel()->getQualifiedKeyName());

                return response()->streamDownload(static function () use ($query, $headers): void {
                    echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
                    echo '<?mso-application progid="Excel.Sheet"?>'."\n";
                    echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '
                        .'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'."\n";
                    echo '<Worksheet ss:Name="Sheet1"><Table>'."\n";

                    echo '<Row>';
                    foreach ($headers as $key) {
                        echo '<Cell><Data ss:Type="String">'.self::xmlEscape((string) $key).'</Data></Cell>';
                    }
                    echo '</Row>'."\n";

                    // 分批 chunk（每批 500、上限 5000 行）并预加载关联，避免一次性水合全部模型
                    $written = 0;
                    $query->chunk(500, static function ($rows) use ($headers, &$written): bool {
                        foreach ($rows as $row) {
                            echo '<Row>';
                            foreach ($headers as $key) {
                                $value = data_get($row, $key);
                                if (is_array($value) || is_object($value)) {
                                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                                }
                                $type = is_numeric($value) && ! is_string($value) ? 'Number' : 'String';
                                if (is_string($value) && is_numeric($value) && ! str_starts_with($value, '0')) {
                                    $type = 'Number';
                                }
                                echo '<Cell><Data ss:Type="'.$type.'">'.self::xmlEscape((string) ($value ?? '')).'</Data></Cell>';
                            }
                            echo '</Row>'."\n";
                            $written++;
                        }

                        return $written < 5000;
                    });

                    echo '</Table></Worksheet></Workbook>';
                }, $filename, [
                    'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                ]);
                })
        );
    }

    private static function canExport(mixed $livewire = null): bool
    {
        $user = FoundationConfig::authUser();
        if (! $user instanceof AdminUser) {
            return false;
        }

        if (is_object($livewire) && method_exists($livewire, 'getResource')) {
            $resource = $livewire::getResource();
            if (is_string($resource) && method_exists($resource, 'canViewAny') && ! $resource::canViewAny()) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    private static function exportHeaders(array $columns): array
    {
        return array_values(array_filter(
            array_map(static fn (mixed $column): string => trim((string) $column), $columns),
            static fn (string $column): bool => $column !== '',
        ));
    }

    private static function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /**
     * 从列名（如 roles.name、user.profile.name）提取需要预加载的关系路径，避免流式导出时逐行懒加载。
     *
     * @param  list<string>  $columns
     * @return list<string>
     */
    private static function exportRelations(array $columns): array
    {
        $relations = [];

        foreach ($columns as $key) {
            $parts = explode('.', $key);
            array_pop($parts);

            if ($parts !== []) {
                $relations[] = implode('.', $parts);
            }
        }

        return array_values(array_unique($relations));
    }

    /**
     * 批量更新某字段（如上架/下架、审核通过）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function bulkUpdateAction(
        string $name,
        string $label,
        array $attributes,
        string $color = 'gray',
        bool $requiresConfirmation = true,
    ): BulkAction {
        $action = BulkAction::make($name)
            ->label($label)
            ->color($color)
            ->icon(Heroicon::OutlinedCheckCircle)
            ->action(function (EloquentCollection|Collection $records) use ($attributes): void {
                $records->each(static function ($record) use ($attributes): void {
                    $record->update($attributes);
                });

                Notification::make()
                    ->title('已更新 '.$records->count().' 条')
                    ->success()
                    ->send();
            });

        if ($requiresConfirmation) {
            $action->requiresConfirmation();
        }

        return $action;
    }

    /**
     * Dcat 批量操作下拉。未传自定义时默认「批量删除」。
     *
     * @param  array<int, BulkAction|Action>  $bulkActions
     */
    public static function batchGroup(array $bulkActions = []): BulkActionGroup
    {
        if ($bulkActions === []) {
            $bulkActions = [
                self::defaultDeleteBulkAction(),
            ];
        }

        return BulkActionGroup::make($bulkActions)
            ->label(__('jalen-filament-theme::toolbar.batch'))
            ->icon(Heroicon::OutlinedBars3BottomLeft)
            ->button()
            ->outlined()
            ->color('gray')
            ->size(Buttons::SIZE)
            ->extraAttributes([
                'class' => Buttons::CSS_CLASS.' '.Buttons::CSS_CLASS.'--outline jalen-toolbar-btn jalen-toolbar-btn--batch',
            ]);
    }

    public static function defaultDeleteBulkAction(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->label(__('jalen-filament-theme::toolbar.batch_delete'))
            ->modalHeading(__('jalen-filament-theme::toolbar.confirm_batch_delete'))
            ->modalDescription(__('jalen-filament-theme::toolbar.delete_irreversible'));
    }

    /**
     * 标准工具栏：可选新增 + 批量操作 + 刷新 + 可选尾部动作（导出等）。
     *
     * @param  array<int, BulkAction|Action>  $bulkActions
     * @param  CreateAction|array<int, Action>|false|null  $create
     * @param  array<int, Action>  $trailing
     * @return array<int, Action|BulkActionGroup>
     */
    public static function actions(
        array $bulkActions = [],
        CreateAction|array|false|null $create = null,
        array $trailing = [],
    ): array {
        $leading = [];

        if ($create === null) {
            $leading[] = self::createAction();
        } elseif ($create instanceof CreateAction) {
            $leading[] = $create;
        } elseif (is_array($create)) {
            $leading = $create;
        }

        return [
            ...$leading,
            self::batchGroup($bulkActions),
            ...$trailing,
            self::refreshAction(),
        ];
    }

    /**
     * 挂到 Table：可选新增 + 批量操作 + 刷新。
     *
     * @param  array<int, BulkAction|Action>  $bulkActions
     * @param  CreateAction|array<int, Action>|false|null  $create
     * @param  array<int, Action>  $trailing
     */
    public static function apply(
        Table $table,
        array $bulkActions = [],
        CreateAction|array|false|null $create = null,
        array $trailing = [],
    ): Table {
        return $table->toolbarActions(self::actions($bulkActions, $create, $trailing));
    }
}
