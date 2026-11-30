<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_generated_local_administrators_are_forbidden_outside_the_local_environment(): void
    {
        $this->artisan('app:create-staff', ['--local-admin' => true])->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'admin@example.test']);
    }

    public function test_staff_can_be_provisioned_without_password_arguments_or_default_credentials(): void
    {
        $this->artisan('app:create-staff')
            ->expectsQuestion('Full name', 'Synthetic Administrator')
            ->expectsQuestion('Email address', 'administrator@example.test')
            ->expectsChoice('Staff role', StaffRole::SuperAdministrator->value, [StaffRole::SuperAdministrator->value, StaffRole::TrainingAdministrator->value, StaffRole::RegistrationStaff->value, StaffRole::FinanceStaff->value])
            ->expectsQuestion('Password (12+ characters with upper/lowercase, number and symbol)', 'Synthetic-Secret!27')
            ->expectsQuestion('Confirm password', 'Synthetic-Secret!27')
            ->assertSuccessful();

        $user = User::whereEmail('administrator@example.test')->sole();
        $this->assertTrue($user->hasRole(StaffRole::SuperAdministrator));
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Synthetic-Secret!27', $user->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'staff.provisioned', 'subject_id' => $user->id]);
    }

    public function test_weak_passwords_do_not_create_staff(): void
    {
        $this->artisan('app:create-staff')
            ->expectsQuestion('Full name', 'Synthetic Administrator')
            ->expectsQuestion('Email address', 'weak@example.test')
            ->expectsQuestion('Staff role', StaffRole::TrainingAdministrator->value)
            ->expectsQuestion('Password (12+ characters with upper/lowercase, number and symbol)', 'weak')
            ->expectsQuestion('Confirm password', 'weak')
            ->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'weak@example.test']);
    }
}
