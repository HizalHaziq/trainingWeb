<?php

namespace App\Policies;

class CertificatePolicy extends PermissionPolicy
{
    protected string $viewPermission = 'certificates.view';

    protected string $managePermission = 'certificates.manage';
}
