<?php

namespace App\Policies;

class ParticipantPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'participants.view';

    protected string $managePermission = 'participants.manage';
}
