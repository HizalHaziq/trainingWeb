<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PaymentPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'payments.view';

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function reconcile(User $user): bool
    {
        return $user->can('payments.reconcile');
    }

    public function refund(User $user): bool
    {
        return $user->can('refunds.manage');
    }

    public function export(User $user): bool
    {
        return $user->can('reports.export');
    }
}
