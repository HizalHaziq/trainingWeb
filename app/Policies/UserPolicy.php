<?php

namespace App\Policies;

use App\Models\User;
use App\Services\StaffAccountService;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'staff.manage';

    protected string $managePermission = 'staff.manage';

    public function viewAny(User $user): bool
    {
        return StaffAccountService::canManage($user);
    }

    public function create(User $user): bool
    {
        return StaffAccountService::canManage($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $model instanceof User && StaffAccountService::canChangeAccount($user, $model);
    }
}
