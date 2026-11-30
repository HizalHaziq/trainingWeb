<?php

namespace App\Policies;

class AttendanceRecordPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'certificates.view';

    protected string $managePermission = 'certificates.manage';
}
