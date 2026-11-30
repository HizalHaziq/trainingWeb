<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class BannerPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'banners.view';

    protected string $managePermission = 'banners.manage';

    public function delete(User $user, Model $model): bool
    {
        return $user->can('banners.manage');
    }

    public function reorder(User $user): bool
    {
        return $user->can('banners.manage');
    }
}
