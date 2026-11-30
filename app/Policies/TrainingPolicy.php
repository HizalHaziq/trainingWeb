<?php

namespace App\Policies;

class TrainingPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'trainings.view';

    protected string $managePermission = 'trainings.manage';
}
