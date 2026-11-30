<?php

namespace App\Policies;

class TrainingCategoryPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'categories.view';

    protected string $managePermission = 'categories.manage';
}
