<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Widgets\FinanceOverview;
use App\Filament\Widgets\RecentRegistrations;
use App\Models\Payment;
use App\Models\Training;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public static function staffRoles(): array
    {
        return [
            'super administrator' => [StaffRole::SuperAdministrator],
            'training administrator' => [StaffRole::TrainingAdministrator],
            'registration staff' => [StaffRole::RegistrationStaff],
            'finance staff' => [StaffRole::FinanceStaff],
        ];
    }

    #[DataProvider('staffRoles')]
    public function test_staff_can_load_only_their_authorized_dashboard_sections(StaffRole $role): void
    {
        $user = $this->staff($role);
        $response = $this->actingAs($user)->get('/admin')->assertOk()->assertSee('Dashboard');

        if ($user->can('payments.view')) {
            $response->assertSee('Payment issues to review');
            $this->get('/admin/payments')->assertOk()->assertSee('Confirmed live revenue');
        } else {
            $response->assertDontSee('Payment issues to review');
        }
        $user->can('registrations.view') ? $response->assertSee('Recent registrations') : $response->assertDontSee('Recent registrations');
    }

    public function test_participants_and_users_without_roles_are_forbidden_even_when_authenticated(): void
    {
        foreach ([$this->staff(StaffRole::Participant), User::factory()->create()] as $user) {
            $this->actingAs($user)->get('/admin')->assertForbidden();
        }
    }

    public function test_deactivated_staff_lose_access_during_an_existing_session(): void
    {
        $user = $this->staff();
        $this->actingAs($user)->get('/admin')->assertOk();
        $user->forceFill(['is_active' => false])->save();
        $this->get('/admin')->assertForbidden();
        $this->assertFalse($user->can('trainings.manage'));
        $this->assertFalse($user->can('viewAny', Training::class));
    }

    public function test_role_permissions_are_enforced_by_laravel_policies(): void
    {
        $trainingAdmin = $this->staff(StaffRole::TrainingAdministrator);
        $finance = $this->staff(StaffRole::FinanceStaff);
        $participant = $this->staff(StaffRole::Participant);

        $this->assertTrue($trainingAdmin->can('create', Training::class));
        $this->assertFalse($finance->can('create', Training::class));
        $this->assertFalse($participant->can('viewAny', Training::class));
        $this->assertTrue($finance->can('viewAny', Payment::class));
        $this->assertFalse($trainingAdmin->can('viewAny', Payment::class));
        $this->assertFalse($finance->can('create', Payment::class));
        $this->assertFalse($trainingAdmin->can('viewAny', User::class));
        $this->assertTrue($this->staff()->can('viewAny', User::class));
    }

    public function test_direct_widget_mounts_cannot_bypass_permissions(): void
    {
        $this->actingAs($this->staff(StaffRole::TrainingAdministrator));
        Livewire::test(FinanceOverview::class)->assertForbidden();
        Livewire::test(RecentRegistrations::class)->assertForbidden();
    }

    public function test_role_seeding_is_idempotent_and_does_not_grant_staff_access_to_participants(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->assertDatabaseCount('roles', 5);
        $this->assertSame(0, $this->staff(StaffRole::Participant)->getAllPermissions()->count());
    }
}
