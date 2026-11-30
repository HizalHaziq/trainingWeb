<?php

namespace App\Services;

use App\Enums\StaffRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffAccountService
{
    public const SESSION_REVISION_KEY = 'staff.access_revision';

    /** @return list<StaffRole> */
    public static function assignableRoles(): array
    {
        return [StaffRole::TrainingAdministrator, StaffRole::RegistrationStaff, StaffRole::FinanceStaff];
    }

    public static function canManage(User $actor): bool
    {
        return $actor->hasRole(StaffRole::SuperAdministrator) && $actor->can('staff.manage');
    }

    public static function canChangeAccount(User $actor, User $account): bool
    {
        return self::canManage($actor)
            && ! $actor->is($account)
            && ! $account->hasRole(StaffRole::SuperAdministrator)
            && $account->hasAnyRole(self::assignableRoles());
    }

    public static function accessRevision(User $account): ?int
    {
        return AuditLog::whereMorphedTo('subject', $account)
            ->where('event', 'staff.access_changed')
            ->latest('id')
            ->value('id');
    }

    /** @param array{name: string, email: string, password: string, role: string} $input */
    public static function provision(User $actor, array $input): User
    {
        Gate::forUser($actor)->authorize('create', User::class);
        $data = Validator::validate($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users')],
            'password' => ['required', Password::defaults()],
            'role' => ['required', Rule::enum(StaffRole::class)->only(self::assignableRoles())],
        ]);

        return DB::transaction(function () use ($actor, $data): User {
            $account = User::create([
                'name' => trim($data['name']),
                'email' => Str::lower(trim($data['email'])),
                'password' => $data['password'],
            ]);
            $account->forceFill(['is_active' => true, 'email_verified_at' => now()])->save();
            $account->syncRoles([$data['role']]);
            self::recordChange($actor, $account, 'staff.created', ['roles' => [$data['role']], 'active' => true]);

            return $account;
        }, 3);
    }

    public static function changeAccess(User $actor, User $account, string $role, bool $active): void
    {
        Gate::forUser($actor)->authorize('update', $account);
        Validator::validate(['role' => $role], [
            'role' => ['required', Rule::enum(StaffRole::class)->only(self::assignableRoles())],
        ]);

        DB::transaction(function () use ($actor, $account, $role, $active): void {
            $account = User::whereKey($account->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $account);

            $before = ['roles' => $account->getRoleNames()->sort()->values()->all(), 'active' => $account->is_active];
            $after = ['roles' => [$role], 'active' => $active];
            if ($before === $after) {
                return;
            }

            $account->is_active = $active;
            $account->setRememberToken(Str::random(60));
            $account->save();
            $account->syncRoles([$role]);
            if (! $active && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $account->id)->delete();
            }

            self::recordChange($actor, $account, 'staff.access_changed', ['before' => $before, 'after' => $after]);
        }, 3);
    }

    /** @param array<string, mixed> $metadata */
    private static function recordChange(User $actor, User $account, string $event, array $metadata): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'event' => $event,
            'subject_type' => User::class,
            'subject_id' => $account->id,
            'metadata' => $metadata,
        ]);
    }
}
