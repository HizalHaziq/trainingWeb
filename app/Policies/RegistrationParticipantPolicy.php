<?php

namespace App\Policies;

class RegistrationParticipantPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'registrations.view';

    protected string $managePermission = 'registrations.manage';
}
