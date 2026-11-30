<?php

namespace App\Filament\Resources\Users;

use App\Enums\StaffRole;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Services\StaffAccountService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static ?string $navigationLabel = 'Staff Accounts';

    protected static ?string $pluralModelLabel = 'Staff accounts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'System Settings';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->role([StaffRole::SuperAdministrator, ...StaffAccountService::assignableRoles()])
            ->with('roles');
    }

    public static function roleField(): Select
    {
        return Select::make('role')
            ->label('Staff role')
            ->options(collect(StaffAccountService::assignableRoles())->mapWithKeys(fn (StaffRole $role) => [$role->value => $role->label()]))
            ->required();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('roles.name')->label('Assigned role')->badge()
                    ->formatStateUsing(fn (string $state): string => StaffRole::tryFrom($state)?->label() ?? $state),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Active')])
            ->recordActions([
                Action::make('changeAccess')
                    ->label('Change access')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->modalDescription('Choose the account’s staff role and sign-in status.')
                    ->authorize(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->fillForm(fn (User $record): array => ['role' => $record->roles->first()?->name, 'active' => $record->is_active])
                    ->schema([
                        self::roleField()->helperText('Saving replaces the current staff role with the selected role.'),
                        Toggle::make('active')->label('Allow staff sign-in')->helperText('Turn off to suspend access. You can reactivate the account here.'),
                    ])
                    ->action(function (User $record, array $data): void {
                        StaffAccountService::changeAccess(auth()->user(), $record, $data['role'], (bool) $data['active']);
                        Notification::make()->title('Staff access saved')->success()->send();
                    }),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
