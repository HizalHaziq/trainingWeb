<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class PermissionPolicy
{
    protected string $viewPermission;

    protected string $managePermission;

    public function before(User $user): ?bool
    {
        return $user->is_active && $user->email_verified_at !== null ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return $user->can($this->viewPermission);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can($this->managePermission);
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can($this->managePermission);
    }

    public function delete(User $user, Model $model): bool
    {
        // Retain records; archival/cancellation workflows arrive in later phases.
        return false;
    }

    public function restore(User $user, Model $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }
}
