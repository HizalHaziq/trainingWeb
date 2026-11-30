<?php

namespace App\Policies;

use App\Models\TrainingImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TrainingImagePolicy extends PermissionPolicy
{
    protected string $viewPermission = 'trainings.view';

    protected string $managePermission = 'trainings.manage';

    public function delete(User $user, Model $model): bool
    {
        return $model instanceof TrainingImage && $model->training !== null
            && ! $model->training->trashed() && $user->can('update', $model->training);
    }
}
