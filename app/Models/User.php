<?php

namespace App\Models;

use App\Enums\StaffRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar
{
    protected string $guard_name = 'web';

    protected $attributes = ['is_active' => true];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use HasRoles {
        checkPermissionTo as private checkAssignedPermissionTo;
    }

    public function checkPermissionTo($permission, ?string $guardName = null): bool
    {
        return $this->is_active && $this->email_verified_at !== null
            && $this->checkAssignedPermissionTo($permission, $guardName);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && $this->is_active
            && $this->email_verified_at !== null
            && $this->can('admin.access');
    }

    public function getFilamentAvatarUrl(): ?string
    {
        // Keep staff names away from external avatar services.
        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="20" fill="#0f766e"/><path d="M12 31c0-10 16-10 16 0M20 9a6 6 0 1 0 0 12 6 6 0 0 0 0-12" fill="#fff"/></svg>');
    }

    public function participant(): HasOne
    {
        return $this->hasOne(Participant::class);
    }

    public function hasIndividualAccess(): bool
    {
        return $this->is_active && $this->getRoleNames()->all() === [StaffRole::Participant->value];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function companyCoordinators(): HasMany
    {
        return $this->hasMany(CompanyCoordinator::class);
    }

    public function activeCompanyCoordinator(): ?CompanyCoordinator
    {
        if (! CompanyCoordinator::supportsCompanyPortalSchema($this->getConnectionName())) {
            return null;
        }

        return $this->companyCoordinators()
            ->with('company')
            ->approved()
            ->whereHas('company', fn ($q) => $q->verified())
            ->orderByDesc('is_primary')
            ->first();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
