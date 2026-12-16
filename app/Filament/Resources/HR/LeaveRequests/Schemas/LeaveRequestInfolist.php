<?php

namespace App\Filament\Resources\HR\LeaveRequests\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeaveRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.sections.leave_details'))
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('employee.name')
                            ->label(__('admin.fields.employee')),
                        TextEntry::make('type')
                            ->label(__('admin.fields.type'))
                            ->badge(),
                        TextEntry::make('status')
                            ->label(__('admin.fields.status'))
                            ->badge(),
                        TextEntry::make('start_date')
                            ->label(__('admin.fields.start_date'))
                            ->date(),
                        TextEntry::make('end_date')
                            ->label(__('admin.fields.end_date'))
                            ->date(),
                        TextEntry::make('days_requested')
                            ->label(__('admin.fields.days_requested'))
                            ->suffix(' '.__('admin.suffixes.days')),
                        TextEntry::make('start_time')
                            ->label(__('admin.fields.start_time'))
                            ->time('H:i')
                            ->placeholder(__('admin.placeholders.none')),
                        TextEntry::make('end_time')
                            ->label(__('admin.fields.end_time'))
                            ->time('H:i')
                            ->placeholder(__('admin.placeholders.none')),
                        TextEntry::make('reason')
                            ->label(__('admin.fields.reason'))
                            ->columnSpanFull(),
                    ]),

                Section::make(__('admin.sections.review'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('approver.name')
                            ->label(__('admin.fields.approver'))
                            ->placeholder(__('admin.placeholders.approver_unset')),
                        TextEntry::make('reviewed_at')
                            ->label(__('admin.fields.reviewed_at'))
                            ->dateTime()
                            ->placeholder(__('admin.placeholders.not_reviewed')),
                        TextEntry::make('reviewer_notes')
                            ->label(__('admin.fields.reviewer_notes'))
                            ->placeholder(__('admin.placeholders.no_notes'))
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
