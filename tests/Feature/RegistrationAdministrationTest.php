<?php

namespace Tests\Feature;

use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Enums\TrainingStatus;
use App\Models\Company;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RegistrationAdministrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_and_registration_staff_can_access_registration_management(): void
    {
        $superAdmin = $this->staff(StaffRole::SuperAdministrator);
        $regStaff = $this->staff(StaffRole::RegistrationStaff);

        $this->actingAs($superAdmin)
            ->get('/admin/registrations')
            ->assertOk();

        $this->actingAs($regStaff)
            ->get('/admin/registrations')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get('/admin/companies')
            ->assertOk();

        $this->actingAs($regStaff)
            ->get('/admin/companies')
            ->assertOk();
    }

    public function test_unauthorized_roles_cannot_access_registration_or_company_management(): void
    {
        $trainingAdmin = $this->staff(StaffRole::TrainingAdministrator);
        $financeStaff = $this->staff(StaffRole::FinanceStaff);
        $participant = User::factory()->create();
        $participant->assignRole(StaffRole::Participant);

        // Training admin denied
        $this->actingAs($trainingAdmin)->get('/admin/registrations')->assertForbidden();
        $this->actingAs($trainingAdmin)->get('/admin/companies')->assertForbidden();

        // Finance staff denied
        $this->actingAs($financeStaff)->get('/admin/registrations')->assertForbidden();
        $this->actingAs($financeStaff)->get('/admin/companies')->assertForbidden();

        // Participant denied from admin panel
        $this->actingAs($participant)->get('/admin/registrations')->assertForbidden();
        $this->actingAs($participant)->get('/admin/companies')->assertForbidden();
    }

    public function test_registration_staff_can_view_registration_details_and_participants(): void
    {
        $staff = $this->staff(StaffRole::RegistrationStaff);
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $reg = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Kamarul Ariffin', 'email' => 'kamarul@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        $this->actingAs($staff)
            ->get("/admin/registrations/{$reg->id}")
            ->assertOk()
            ->assertSee($reg->reference)
            ->assertSee($training->title);
    }

    public function test_company_management_create_and_update(): void
    {
        $staff = $this->staff(StaffRole::RegistrationStaff);

        $this->actingAs($staff);

        $company = Company::create([
            'name' => 'Penta Tech Sdn Bhd',
            'registration_number' => '202401019988',
            'contact_person' => 'Cik Nadia',
            'billing_email' => 'nadia@pentatech.test',
            'phone' => '+60388776655',
            'billing_address' => 'Suite 5, Menara 2, KL Sentral',
        ]);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Penta Tech Sdn Bhd',
            'contact_person' => 'Cik Nadia',
        ]);

        $company->update([
            'contact_person' => 'Puan Nadia Binti Omar',
            'phone' => '+60388776699',
        ]);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'contact_person' => 'Puan Nadia Binti Omar',
            'phone' => '+60388776699',
        ]);
    }

    public function test_company_registration_number_uniqueness(): void
    {
        $staff = $this->staff(StaffRole::RegistrationStaff);
        $this->actingAs($staff);

        Company::create([
            'name' => 'Company A',
            'registration_number' => 'UNIQUE-SSM-12345',
            'billing_email' => 'a@example.test',
        ]);

        $this->expectException(QueryException::class);

        Company::create([
            'name' => 'Company B',
            'registration_number' => 'UNIQUE-SSM-12345',
            'billing_email' => 'b@example.test',
        ]);
    }
}
