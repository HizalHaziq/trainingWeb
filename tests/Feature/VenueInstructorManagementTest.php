<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Resources\Instructors\Pages\CreateInstructor;
use App\Filament\Resources\Instructors\Pages\EditInstructor;
use App\Filament\Resources\Instructors\Pages\ListInstructors;
use App\Filament\Resources\Instructors\RelationManagers\SessionsRelationManager as InstructorSchedules;
use App\Filament\Resources\Trainings\Pages\EditTraining;
use App\Filament\Resources\Trainings\RelationManagers\SessionsRelationManager;
use App\Filament\Resources\Venues\Pages\CreateVenue;
use App\Filament\Resources\Venues\Pages\EditVenue;
use App\Filament\Resources\Venues\Pages\ListVenues;
use App\Models\Instructor;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\Venue;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VenueInstructorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_manager_can_create_edit_search_and_deactivate_a_venue_without_losing_schedules(): void
    {
        $this->actingAs($this->staff(StaffRole::TrainingAdministrator));
        Livewire::test(CreateVenue::class)->fillForm([
            'name' => 'Synthetic Learning Centre', 'type' => 'physical', 'city' => 'Shah Alam', 'state' => 'Selangor',
            'postal_code' => '40000', 'address' => 'Synthetic address', 'contact_email' => 'private-venue@example.test', 'contact_phone' => '0000000000', 'is_active' => true,
        ])->call('create')->assertHasNoFormErrors()->assertRedirect();
        $venue = Venue::sole();
        $session = TrainingSession::factory()->for($venue)->create();
        Livewire::test(EditVenue::class, ['record' => $venue->id])->fillForm(['name' => 'Updated Learning Centre', 'postal_code' => '40100'])->call('save')->assertHasNoFormErrors();
        Livewire::test(ListVenues::class)->searchTable('Updated Learning')->assertCanSeeTableRecords([$venue])
            ->callAction(TestAction::make('deactivate')->table($venue))->assertHasNoFormErrors();
        $this->assertFalse($venue->fresh()->is_active);
        $this->assertSame('40100', $venue->fresh()->postal_code);
        $this->assertSame('private-venue@example.test', $venue->fresh()->contact_email);
        $this->assertSame('0000000000', $venue->fresh()->contact_phone);
        $this->assertSame($venue->id, $session->fresh()->venue_id);
        $this->assertFalse(Gate::allows('delete', $venue));
    }

    public function test_instructor_profile_and_photo_can_be_managed_and_schedules_remain_after_deactivation(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff(StaffRole::TrainingAdministrator));
        Livewire::test(CreateInstructor::class)->fillForm([
            'name' => 'Synthetic Trainer', 'professional_title' => 'Learning facilitator', 'specialization' => 'Workplace learning',
            'biography' => 'A fictional instructor biography.', 'email' => 'private-trainer@example.test', 'phone' => '0000000000',
            'photo_path' => $this->imageUpload('profile.png'), 'is_active' => true,
        ])->call('create')->assertHasNoFormErrors()->assertRedirect();
        $instructor = Instructor::sole();
        Storage::disk('public')->assertExists($instructor->photo_path);
        $session = TrainingSession::factory()->for($instructor)->create();
        Livewire::test(EditInstructor::class, ['record' => $instructor->id])->fillForm(['professional_title' => 'Senior facilitator'])->call('save')->assertHasNoFormErrors();
        Livewire::test(InstructorSchedules::class, ['ownerRecord' => $instructor, 'pageClass' => EditInstructor::class])->assertCanSeeTableRecords([$session]);
        Livewire::test(ListInstructors::class)->searchTable('Synthetic')->assertCanSeeTableRecords([$instructor])
            ->callAction(TestAction::make('deactivate')->table($instructor))->assertHasNoFormErrors();
        $this->assertFalse($instructor->fresh()->is_active);
        $this->assertSame('private-trainer@example.test', $instructor->fresh()->email);
        $this->assertSame('0000000000', $instructor->fresh()->phone);
        $this->assertSame($instructor->id, $session->fresh()->instructor_id);
        $this->assertFalse(Gate::allows('delete', $instructor));
    }

    public function test_public_profile_shows_professional_information_and_gallery_but_never_private_contacts(): void
    {
        $instructor = Instructor::factory()->create(['name' => 'Public Trainer', 'professional_title' => 'Senior facilitator', 'specialization' => 'Synthetic learning', 'email' => 'never-public@example.test', 'phone' => '0109999999']);
        $venue = Venue::factory()->create(['contact_email' => 'never-venue@example.test']);
        $training = Training::factory()->published()->create();
        TrainingSession::factory()->for($training)->for($instructor)->for($venue)->create();
        $training->images()->create(['path' => 'demo/missing.webp', 'alt_text' => 'Accessible gallery description', 'sort_order' => 0]);
        $this->get('/trainings/'.$training->slug)->assertOk()->assertSee('Senior facilitator')->assertSee('Synthetic learning')->assertSee('Accessible gallery description')
            ->assertSee('training-fallback.svg')->assertDontSee('never-public@example.test')->assertDontSee('0109999999')->assertDontSee('never-venue@example.test');
        $public = Training::withPublicSessions()->findOrFail($training->id)->sessions->sole()->instructor;
        $this->assertArrayNotHasKey('email', $public->getAttributes());
        $this->assertArrayNotHasKey('phone', $public->getAttributes());
        $this->assertArrayNotHasKey('email', $instructor->toArray());
        $instructor->update(['is_active' => false]);
        $this->get('/trainings/'.$training->slug)->assertOk()->assertDontSee('Public Trainer')->assertDontSee('Senior facilitator');
    }

    public function test_invalid_contact_details_and_required_fields_return_validation_errors(): void
    {
        $this->actingAs($this->staff());
        Livewire::test(CreateVenue::class)->fillForm(['name' => '', 'city' => '', 'contact_email' => 'invalid'])->call('create')->assertHasFormErrors(['name', 'city', 'contact_email']);
        Livewire::test(CreateInstructor::class)->fillForm(['name' => '', 'email' => 'invalid'])->call('create')->assertHasFormErrors(['name', 'email']);
        $this->assertDatabaseCount('venues', 0);
        $this->assertDatabaseCount('instructors', 0);
    }

    public function test_inactive_assignments_can_be_retained_but_cannot_be_selected_for_new_sessions(): void
    {
        $this->actingAs($this->staff());
        $venue = Venue::factory()->create(['is_active' => false]);
        $instructor = Instructor::factory()->create(['is_active' => false]);
        $session = TrainingSession::factory()->for($venue)->for($instructor)->create();
        $manager = SessionsRelationManager::class;
        Livewire::test($manager, ['ownerRecord' => $session->training, 'pageClass' => EditTraining::class])
            ->callAction(TestAction::make('edit')->table($session), data: ['capacity' => 25])->assertHasNoFormErrors();
        Livewire::test($manager, ['ownerRecord' => $session->training, 'pageClass' => EditTraining::class])
            ->callAction(TestAction::make('create')->table(), data: [
                'starts_at' => '2026-12-15 09:00:00', 'ends_at' => '2026-12-15 17:00:00', 'registration_deadline' => '2026-12-14 17:00:00',
                'capacity' => 20, 'venue_id' => $venue->id, 'instructor_id' => $instructor->id, 'status' => 'draft',
            ])->assertHasFormErrors(['venue_id', 'instructor_id']);
        $this->assertSame($venue->id, $session->fresh()->venue_id);
        $this->assertDatabaseCount('training_sessions', 1);
    }

    public static function restrictedRoles(): array
    {
        return [[StaffRole::RegistrationStaff], [StaffRole::FinanceStaff], [StaffRole::Participant]];
    }

    #[DataProvider('restrictedRoles')]
    public function test_restricted_roles_cannot_access_contacts_or_modify_venues_or_instructors(StaffRole $role): void
    {
        $instructor = Instructor::factory()->create();
        $venue = Venue::factory()->create();
        $this->actingAs($this->staff($role));
        foreach (['/admin/venues', '/admin/venues/create', '/admin/venues/'.$venue->id.'/edit', '/admin/instructors', '/admin/instructors/create', '/admin/instructors/'.$instructor->id.'/edit'] as $url) {
            $this->get($url)->assertForbidden();
        }
        Livewire::test(CreateInstructor::class)->assertForbidden();
        Livewire::test(EditVenue::class, ['record' => $venue->id])->assertForbidden();
        Livewire::test(InstructorSchedules::class, ['ownerRecord' => $instructor, 'pageClass' => EditInstructor::class])->assertForbidden();
        $this->assertTrue($venue->fresh()->is_active);
        $this->assertTrue($instructor->fresh()->is_active);
    }
}
