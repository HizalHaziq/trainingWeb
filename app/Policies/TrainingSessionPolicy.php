<?php

namespace App\Policies;

class TrainingSessionPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'sessions.view';

    protected string $managePermission = 'sessions.manage';
}
