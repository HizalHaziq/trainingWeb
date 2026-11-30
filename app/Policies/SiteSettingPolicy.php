<?php

namespace App\Policies;

class SiteSettingPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'settings.manage';

    protected string $managePermission = 'settings.manage';
}
