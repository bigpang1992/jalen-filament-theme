<?php

namespace App\Filament\Resources\HR\Tasks\Schemas;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.sections.task_details'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label(__('admin.fields.title'))
                            ->required()
                            ->maxLength(255),

                        Select::make('project_id')
                            ->label(__('admin.fields.project'))
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('assigned_to')
                            ->label(__('admin.fields.assigned_to'))
                            ->relationship('assignee', 'name')
                            ->searchable()
                            ->preload(),

                        ToggleButtons::make('status')
                            ->label(__('admin.fields.status'))
                            ->options(TaskStatus::class)
                            ->inline()
                            ->required()
                            ->live()
                            ->default(TaskStatus::Backlog)
                            ->columnSpanFull(),

                        Radio::make('priority')
                            ->label(__('admin.fields.priority'))
                            ->options(TaskPriority::class)
                            ->inline()
                            ->required()
                            ->default(TaskPriority::Medium),

                        TextInput::make('estimated_hours')
                            ->label(__('admin.fields.estimated_hours'))
                            ->numeric()
                            ->step(0.5)
                            ->minValue(0)
                            ->maxValue(99999.9)
                            ->suffix(__('admin.suffixes.hours')),

                        DatePicker::make('due_date')
                            ->label(__('admin.fields.due_date')),

                        RichEditor::make('description')
                            ->label(__('admin.fields.description'))
                            ->columnSpanFull(),

                        CheckboxList::make('labels')
                            ->label(__('admin.fields.labels'))
                            ->options([
                                'bug' => __('admin.task_labels.bug'),
                                'feature' => __('admin.task_labels.feature'),
                                'enhancement' => __('admin.task_labels.enhancement'),
                                'documentation' => __('admin.task_labels.documentation'),
                                'design' => __('admin.task_labels.design'),
                                'testing' => __('admin.task_labels.testing'),
                                'refactor' => __('admin.task_labels.refactor'),
                                'urgent' => __('admin.task_labels.urgent'),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),

                        DateTimePicker::make('completed_at')
                            ->label(__('admin.fields.completed_at'))
                            ->visible(fn (Get $get): bool => in_array($get('status'), [
                                TaskStatus::Completed,
                                TaskStatus::Completed->value,
                            ])),
                    ]),
            ]);
    }
}
