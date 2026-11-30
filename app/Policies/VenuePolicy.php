<?php

namespace App\Policies;

class VenuePolicy extends PermissionPolicy
{
    protected string $viewPermission = 'venues.view';

    protected string $managePermission = 'venues.manage';
}
