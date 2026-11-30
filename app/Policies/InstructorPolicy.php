<?php

namespace App\Policies;

class InstructorPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'instructors.view';

    protected string $managePermission = 'instructors.manage';
}
