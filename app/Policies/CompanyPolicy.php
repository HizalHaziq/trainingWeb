<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('companies.manage');
    }

    public function view(User $user, Company $company): bool
    {
        return $user->can('companies.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('companies.manage');
    }

    public function update(User $user, Company $company): bool
    {
        return $user->can('companies.manage');
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->can('companies.manage');
    }

    public function verify(User $user, Company $company): bool
    {
        return $user->can('companies.manage');
    }

    /**
     * Public company association (selecting or proposing a sponsoring company during registration)
     * never grants organization-wide management or coordinator authority.
     */
    public function manageAsCompanyRepresentative(User $user, Company $company): bool
    {
        return $user->can('companies.manage');
    }
}
