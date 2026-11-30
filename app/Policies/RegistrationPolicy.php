<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationAccessService;

class RegistrationPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'registrations.view';

    protected string $managePermission = 'registrations.manage';

    public function manageTrackingAccess(User $user, Registration $registration): bool
    {
        return $user->can('admin.access')
            && $this->update($user, $registration)
            && RegistrationAccessService::isIndividual($registration)
            && $registration->registrationParticipants()->count() === 1;
    }
}
