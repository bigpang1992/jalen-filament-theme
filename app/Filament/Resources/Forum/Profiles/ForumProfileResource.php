<?php

namespace App\Filament\Resources\Forum\Profiles;

use App\Filament\Clusters\Forum\ForumMembersCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Forum\Profiles\Pages\ManageForumProfiles;
use App\Filament\Support\ForumAdmin;
use App\Models\Forum\ForumProfile;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ForumProfileResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'forum';

    protected static string $appNavKey = 'forum_profiles';

    protected static string $permissionPrefix = 'forum';

    protected static ?string $model = ForumProfile::class;

    protected static ?string $slug = 'forum/profiles';

    protected static ?string $recordTitleAttribute = 'username';

    protected static ?string $cluster = ForumMembersCluster::class;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['customer', 'group']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ForumAdmin::text('username', 20)->required()->regex(ForumProfiles::USERNAME_PATTERN)->unique(ignoreRecord: true),
            ForumAdmin::text('signature', 200),
            ForumAdmin::select('group_id', [])->options(fn (): array => ForumAdmin::groups()),
            ForumAdmin::toggle('group_locked', false)->helperText(ForumAdmin::label('group_locked_help')),
            ForumAdmin::number('exp'),
            ForumAdmin::select('status', self::statuses())->required(),
            DateTimePicker::make('status_until')->label(ForumAdmin::label('status_until'))->helperText(ForumAdmin::label('status_until_help')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('username')->searchable(),
                ForumAdmin::column('customer.email', 'email')->searchable(),
                ForumAdmin::column('group.name', 'group_id'),
                ForumAdmin::column('exp')->sortable(),
                ForumAdmin::column('credit')->sortable(),
                ForumAdmin::column('thread_count')->sortable()->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::column('reply_count')->sortable()->toggleable(isToggledHiddenByDefault: true),
                ForumAdmin::statusColumn(),
                ForumAdmin::column('status_until')->dateTime('Y-m-d H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(ForumAdmin::label('status'))->options(self::statuses()),
                SelectFilter::make('group_id')->label(ForumAdmin::label('group_id'))->options(fn (): array => ForumAdmin::groups()),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                EditAction::make()->after(fn (ForumProfile $record) => ForumProfiles::syncLevel($record)),
                self::creditAction(),
            ]);
    }

    private static function creditAction(): Action
    {
        return Action::make('credit')
            ->label(ForumAdmin::label('adjust_credit'))
            ->icon('heroicon-o-banknotes')
            ->visible(fn (ForumProfile $record): bool => static::canEdit($record))
            ->fillForm(fn (): array => ['nonce' => (string) Str::uuid()])
            ->schema([
                Hidden::make('nonce')->required()->uuid(),
                TextInput::make('delta')->label(ForumAdmin::label('delta'))->integer()->required()->minValue(-1000000)->maxValue(1000000),
            ])
            ->action(function (ForumProfile $record, array $data): void {
                abort_unless(static::canEdit($record), 403);
                ForumRewards::changeCredit((int) $record->customer_id, (int) $data['delta'], ForumRewards::ADJUST, 'adjust:'.$record->id.':'.$data['nonce'], null, false);
            });
    }

    /** @return array<string, string> */
    private static function statuses(): array
    {
        return ForumAdmin::options('status', [ForumProfile::ACTIVE, ForumProfile::MUTED, ForumProfile::BANNED]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageForumProfiles::route('/')];
    }
}
