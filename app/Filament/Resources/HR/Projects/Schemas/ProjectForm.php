<?php

namespace App\Filament\Resources\HR\Projects\Schemas;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Filament\DemoIconAlias;
use App\Models\HR\Employee;
use App\Models\HR\Project;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make(__('admin.tabs.project'))
                    ->schema([
                        Tab::make(__('admin.tabs.overview'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_FORM_TABS_OVERVIEW) ?? Heroicon::InformationCircle)
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('admin.fields.name'))
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (string $operation, $state, Set $set): void {
                                        if ($operation !== 'create') {
                                            return;
                                        }

                                        $set('slug', Str::slug($state));
                                    }),

                                TextInput::make('slug')
                                    ->label(__('admin.fields.slug'))
                                    ->disabled()
                                    ->dehydrated()
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(Project::class, 'slug', ignoreRecord: true),

                                RichEditor::make('description')
                                    ->label(__('admin.fields.description'))
                                    ->columnSpanFull(),

                                Select::make('department_id')
                                    ->label(__('admin.fields.department'))
                                    ->relationship('department', 'name')
                                    ->searchable()
                                    ->preload(),

                                ToggleButtons::make('status')
                                    ->label(__('admin.fields.status'))
                                    ->options(ProjectStatus::class)
                                    ->inline()
                                    ->required()
                                    ->default(ProjectStatus::Planning),

                                ToggleButtons::make('priority')
                                    ->label(__('admin.fields.priority'))
                                    ->options(TaskPriority::class)
                                    ->inline()
                                    ->required()
                                    ->default(TaskPriority::Medium),

                                ColorPicker::make('color')
                                    ->label(__('admin.fields.color')),

                                DatePicker::make('start_date')
                                    ->label(__('admin.fields.start_date'))
                                    ->required(),

                                DatePicker::make('end_date')
                                    ->label(__('admin.fields.end_date'))
                                    ->minDate(fn (Get $get) => $get('start_date')),
                            ]),

                        Tab::make(__('admin.tabs.plan'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_FORM_TABS_PLAN) ?? Heroicon::ClipboardDocumentList)
                            ->schema([
                                Builder::make('plan')
                                    ->label(__('admin.fields.plan'))
                                    ->hiddenLabel()
                                    ->blocks([
                                        Block::make('milestone')
                                            ->label(__('admin.fields.milestone'))
                                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_FORM_BLOCKS_MILESTONE) ?? Heroicon::Flag)
                                            ->schema([
                                                TextInput::make('title')
                                                    ->label(__('admin.fields.title'))
                                                    ->required(),
                                                DatePicker::make('target_date')
                                                    ->label(__('admin.fields.target_date'))
                                                    ->required(),
                                                Textarea::make('description')
                                                    ->label(__('admin.fields.description'))
                                                    ->rows(2),
                                            ]),

                                        Block::make('task_group')
                                            ->label(__('admin.fields.task_group'))
                                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_FORM_BLOCKS_TASK_GROUP) ?? Heroicon::ListBullet)
                                            ->schema([
                                                TextInput::make('title')
                                                    ->label(__('admin.fields.title'))
                                                    ->required(),
                                                Select::make('assignee')
                                                    ->label(__('admin.fields.assignee'))
                                                    ->options(fn () => Employee::pluck('name', 'id')),
                                                TagsInput::make('tasks')
                                                    ->label(__('admin.fields.task'))
                                                    ->placeholder(__('admin.placeholders.add_task')),
                                            ]),

                                        Block::make('checkpoint')
                                            ->label(__('admin.fields.checkpoint'))
                                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_FORM_BLOCKS_CHECKPOINT) ?? Heroicon::CheckCircle)
                                            ->schema([
                                                TextInput::make('title')
                                                    ->label(__('admin.fields.title'))
                                                    ->required(),
                                                DatePicker::make('date')
                                                    ->label(__('admin.fields.date'))
                                                    ->required(),
                                                Select::make('status')
                                                    ->label(__('admin.fields.status'))
                                                    ->options([
                                                        'pending' => __('admin.checkpoint_status.pending'),
                                                        'passed' => __('admin.checkpoint_status.passed'),
                                                        'failed' => __('admin.checkpoint_status.failed'),
                                                    ]),
                                            ]),
                                    ])
                                    ->columnSpanFull(),
                            ]),

                        Tab::make(__('admin.tabs.budget'))
                            ->icon(FilamentIcon::resolve(DemoIconAlias::RESOURCES_HR_PROJECTS_FORM_TABS_BUDGET) ?? Heroicon::CurrencyDollar)
                            ->columns(2)
                            ->schema([
                                TextInput::make('budget')
                                    ->label(__('admin.fields.budget'))
                                    ->required()
                                    ->numeric()
                                    ->prefix('$')
                                    ->minValue(0)
                                    ->maxValue(9999999999.99)
                                    ->default(0),

                                TextInput::make('spent')
                                    ->label(__('admin.fields.spent'))
                                    ->numeric()
                                    ->prefix('$')
                                    ->minValue(0)
                                    ->maxValue(9999999999.99)
                                    ->disabled()
                                    ->dehydrated()
                                    ->required()
                                    ->default(0),

                                TextInput::make('estimated_hours')
                                    ->label(__('admin.fields.estimated_hours'))
                                    ->numeric()
                                    ->suffix(__('admin.suffixes.hours'))
                                    ->minValue(0)
                                    ->maxValue(9999999.9)
                                    ->required()
                                    ->default(0),

                                TextInput::make('actual_hours')
                                    ->label(__('admin.fields.actual_hours'))
                                    ->numeric()
                                    ->suffix(__('admin.suffixes.hours'))
                                    ->minValue(0)
                                    ->maxValue(9999999.9)
                                    ->disabled()
                                    ->dehydrated()
                                    ->required()
                                    ->default(0),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
