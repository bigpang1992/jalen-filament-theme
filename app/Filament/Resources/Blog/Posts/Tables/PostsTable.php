<?php

namespace App\Filament\Resources\Blog\Posts\Tables;

use App\Filament\DemoIconAlias;
use App\Models\Blog\Post;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->label(__('admin.fields.image'))
                    ->collection('post-images')
                    ->conversion('thumb')
                    ->alt(fn (Post $record): string => $record->title),

                TextColumn::make('title')
                    ->label(__('admin.fields.title'))
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Medium),

                TextColumn::make('slug')
                    ->label(__('admin.fields.slug'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('author.name')
                    ->label(__('admin.fields.author'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->getStateUsing(fn (Post $record): string => $record->published_at?->isPast()
                        ? __('admin.status.published')
                        : __('admin.status.draft'))
                    ->colors([
                        'success' => __('admin.status.published'),
                    ]),

                TextColumn::make('postCategory.name')
                    ->label(__('admin.fields.post_category'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('published_at')
                    ->label(__('admin.fields.published_at'))
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('published_at')
                    ->label(__('admin.fields.published_at'))
                    ->form([
                        DatePicker::make('published_from')
                            ->label(__('admin.fields.published_from'))
                            ->placeholder(fn ($state): string => 'Dec 18, ' . now()->subYear()->format('Y')),
                        DatePicker::make('published_until')
                            ->label(__('admin.fields.published_until'))
                            ->placeholder(fn ($state): string => now()->format('M d, Y')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['published_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('published_at', '>=', $date),
                            )
                            ->when(
                                $data['published_until'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('published_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['published_from'] ?? null) {
                            $indicators['published_from'] = __('admin.filters.published_from', [
                                'date' => Carbon::parse($data['published_from'])->toFormattedDateString(),
                            ]);
                        }
                        if ($data['published_until'] ?? null) {
                            $indicators['published_until'] = __('admin.filters.published_until', [
                                'date' => Carbon::parse($data['published_until'])->toFormattedDateString(),
                            ]);
                        }

                        return $indicators;
                    }),
            ])
            ->defaultSort('published_at', 'desc')
            ->recordActions([
                ActionGroup::make([
                    Action::make('toggle_publish')
                        ->icon(fn (Post $record): string | BackedEnum | Htmlable => $record->published_at?->isPast()
                            ? (FilamentIcon::resolve(DemoIconAlias::RESOURCES_BLOG_POSTS_ACTIONS_UNPUBLISH) ?? Heroicon::XCircle)
                            : (FilamentIcon::resolve(DemoIconAlias::RESOURCES_BLOG_POSTS_ACTIONS_PUBLISH) ?? Heroicon::RocketLaunch))
                        ->label(fn (Post $record): string => $record->published_at?->isPast()
                            ? __('admin.actions.unpublish')
                            : __('admin.actions.publish'))
                        ->color(fn (Post $record): string => $record->published_at?->isPast() ? 'warning' : 'success')
                        ->action(function (Post $record): void {
                            $record->update([
                                'published_at' => $record->published_at?->isPast() ? null : now(),
                            ]);

                            Notification::make()
                                ->title($record->published_at
                                    ? __('admin.notifications.post_published')
                                    : __('admin.notifications.post_unpublished'))
                                ->success()
                                ->send();
                        }),
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()
                        ->action(function (): void {
                            Notification::make()
                                ->title(__('admin.notifications.demo_keep'))
                                ->warning()
                                ->send();
                        }),
                ]),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make()
                    ->action(function (): void {
                        Notification::make()
                            ->title(__('admin.notifications.demo_keep'))
                            ->warning()
                            ->send();
                    }),
            ]);
    }
}
