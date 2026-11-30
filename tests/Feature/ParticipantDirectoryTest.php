<?php

namespace Tests\Feature;

use App\Filament\Resources\Participants\Pages\EditParticipant;
use App\Filament\Resources\Participants\Pages\ListParticipants;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Participant;
use App\Models\User;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ParticipantDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DevelopmentSeeder::class);
    }

    public function test_staff_can_view_participant_directory_with_masked_id_number(): void
    {
        $staff = $this->staff();
        $company = Company::first();

        $participant = Participant::create([
            'user_id' => User::factory()->create()->id,
            'company_id' => $company->id,
            'full_name' => 'Siti Nurhaliza binti Tarudin',
            'email' => 'siti.nur@example.test',
            'phone' => '019-8765432',
            'id_number' => '790111-06-5432',
            'job_title' => 'Safety Executive',
        ]);

        $this->actingAs($staff);

        Livewire::test(ListParticipants::class)
            ->assertSee('Siti Nurhaliza binti Tarudin')
            ->assertSee('siti.nur@example.test')
            ->assertSee('Safety Executive')
            ->assertSee('-5432') // Masked last 4 digits visible
            ->assertDontSee('790111-06-5432'); // Full ID masked
    }

    public function test_participant_masked_id_helper(): void
    {
        $p = new Participant(['id_number' => '900101-14-1234']);
        $this->assertEquals('**********-1234', $p->maskedIdNumber());

        $pShort = new Participant(['id_number' => '1234']);
        $this->assertEquals('****', $pShort->maskedIdNumber());

        $pEmpty = new Participant(['id_number' => null]);
        $this->assertNull($pEmpty->maskedIdNumber());
    }

    public function test_participant_duplicate_detection(): void
    {
        $u1 = User::factory()->create();
        $u2 = User::factory()->create();

        $p1 = Participant::create([
            'user_id' => $u1->id,
            'full_name' => 'Mohd Azlan bin Kassim',
            'email' => 'azlan.kassim@example.test',
            'id_number' => '880505-10-1111',
        ]);

        $this->assertFalse($p1->findDuplicates()['has_duplicates']);

        // Create second participant with matching email
        $p2 = Participant::create([
            'user_id' => $u2->id,
            'full_name' => 'Mohd Azlan Kassim (Personal)',
            'email' => 'azlan.kassim@example.test',
            'id_number' => '880505-10-9999',
        ]);

        $this->assertTrue($p1->fresh()->findDuplicates()['has_duplicates']);
        $this->assertEquals(1, $p1->fresh()->findDuplicates()['duplicate_email_count']);
        $this->assertTrue($p2->findDuplicates()['has_duplicates']);
    }

    public function test_participant_edit_requires_and_logs_correction_reason(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff);

        $participant = Participant::create([
            'user_id' => User::factory()->create()->id,
            'full_name' => 'Farid bin Kamil',
            'email' => 'farid.kamil@example.test',
            'phone' => '013-1234567',
            'id_number' => '850101-08-1234',
        ]);

        Livewire::test(EditParticipant::class, ['record' => $participant->id])
            ->fillForm([
                'full_name' => 'Farid bin Kamil (Amended)',
                'email' => 'farid.kamil@example.test',
                'phone' => '013-9999999',
                'correction_reason' => 'Official name spelling correction requested by participant',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $participant->refresh();
        $this->assertEquals('Farid bin Kamil (Amended)', $participant->full_name);
        $this->assertEquals('013-9999999', $participant->phone);

        // Verify audit log
        $audit = AuditLog::where('subject_type', Participant::class)
            ->where('subject_id', $participant->id)
            ->where('event', 'participant.updated')
            ->first();

        $this->assertNotNull($audit);
        $this->assertEquals($staff->id, $audit->user_id);
        $this->assertEquals('Official name spelling correction requested by participant', $audit->metadata['reason']);
    }

    public function test_unauthenticated_cannot_access_participant_directory(): void
    {
        $this->get('/admin/participants')->assertRedirect('/admin/login');
    }
}
