<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\StaffRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\StaffAccountService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('permissions')
                ->label('Role permissions')
                ->modalHeading('Permissions by role')
                ->modalContent(fn () => view('filament.pages.staff-role-permissions', [
                    'roles' => StaffRole::cases(),
                    'permissions' => Role::where('guard_name', 'web')
                        ->whereIn('name', array_column(StaffRole::cases(), 'value'))
                        ->with('permissions')->get()
                        ->mapWithKeys(fn (Role $role) => [$role->name => $role->permissions->pluck('name')->sort()->all()]),
                ]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),
            Action::make('provision')
                ->label('Add staff account')
                ->authorize('create', User::class)
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('email')->email()->required()->maxLength(255),
                    TextInput::make('password')->label('Initial password')->password()->required()->rule(Password::defaults()),
                    UserResource::roleField(),
                ])
                ->action(function (array $data): void {
                    StaffAccountService::provision(auth()->user(), $data);
                    Notification::make()->title('Staff account created')->success()->send();
                }),
        ];
    }
}
