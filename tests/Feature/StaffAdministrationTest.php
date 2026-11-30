<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Auth\Login;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\StaffAccountService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StaffAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_administrator_can_provision_and_suspend_staff_with_audit_records(): void
    {
        $administrator = $this->staff();
        $account = StaffAccountService::provision($administrator, [
            'name' => 'Example Training Staff',
            'email' => 'training-staff@example.test',
            'password' => 'Example-Initial789!',
            'role' => StaffRole::TrainingAdministrator->value,
        ]);
        $this->assertTrue(Hash::check('Example-Initial789!', $account->password));
        $this->assertTrue($account->can('certificates.manage'));
        $this->assertFalse($account->can('attendance.manage'));

        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'synthetic-staff-session', 'user_id' => $account->id, 'payload' => '', 'last_activity' => now()->timestamp]);
        StaffAccountService::changeAccess($administrator, $account, StaffRole::FinanceStaff->value, false);
        $this->assertFalse($account->fresh()->is_active);
        $this->assertFalse($account->fresh()->can('admin.access'));
        $this->assertDatabaseMissing('sessions', ['id' => 'synthetic-staff-session']);

        StaffAccountService::changeAccess($administrator, $account, StaffRole::FinanceStaff->value, true);
        $this->assertTrue($account->fresh()->can('refunds.manage'));
        $this->assertFalse($account->fresh()->can('staff.manage'));
        $this->assertSame(3, AuditLog::where('subject_type', User::class)->where('subject_id', $account->id)->count());
    }

    public function test_staff_cannot_elevate_themselves_or_change_protected_accounts(): void
    {
        $administrator = $this->staff();
        $otherAdministrator = $this->staff();
        $ordinaryStaff = $this->staff(StaffRole::TrainingAdministrator);
        $ordinaryStaff->givePermissionTo(Permission::findByName('staff.manage'));

        foreach ([[$ordinaryStaff, $ordinaryStaff], [$administrator, $administrator], [$administrator, $otherAdministrator]] as [$actor, $target]) {
            try {
                StaffAccountService::changeAccess($actor, $target, StaffRole::FinanceStaff->value, false);
                $this->fail('An unauthorized staff access change was allowed.');
            } catch (AuthorizationException) {
                $this->assertTrue($target->fresh()->is_active);
            }
        }

        $this->expectException(ValidationException::class);
        StaffAccountService::changeAccess($administrator, $ordinaryStaff, StaffRole::SuperAdministrator->value, true);
    }

    public function test_reactivation_requires_fresh_sign_in_for_an_existing_file_session(): void
    {
        config(['session.driver' => 'file']);
        $administrator = $this->staff();
        $account = $this->staff(StaffRole::RegistrationStaff);
        $role = StaffRole::RegistrationStaff->value;
        $this->actingAs($account)->get('/admin')->assertOk();

        StaffAccountService::changeAccess($administrator, $account, $role, false);
        StaffAccountService::changeAccess($administrator, $account, $role, true);

        $this->actingAs($account->fresh())->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();

        Livewire::test(Login::class)->fillForm(['email' => $account->email, 'password' => 'password'])
            ->call('authenticate')->assertHasNoFormErrors()->assertRedirect();
        $this->assertAuthenticatedAs($account);
        $this->get('/admin')->assertOk();
    }

    public function test_audit_view_excludes_sensitive_metadata_and_restricts_access(): void
    {
        $administrator = $this->staff();
        $ordinaryStaff = $this->staff(StaffRole::RegistrationStaff);
        AuditLog::create([
            'event' => 'example.sensitive',
            'subject_type' => User::class,
            'subject_id' => $ordinaryStaff->id,
            'metadata' => ['private_field' => 'private-fixture@example.test'],
        ]);

        $this->actingAs($ordinaryStaff)->get(UserResource::getUrl())->assertForbidden();
        $this->get(AuditLogResource::getUrl())->assertForbidden();

        $this->actingAs($administrator)->get(UserResource::getUrl())->assertOk()->assertSee('Staff accounts');
        $this->get(AuditLogResource::getUrl())->assertOk()
            ->assertSee('example.sensitive')
            ->assertDontSee('private-fixture@example.test')
            ->assertDontSee('private_field');
    }
}
