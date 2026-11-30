<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Enums\TrainingStatus;
use App\Filament\Resources\Trainings\Pages\CreateTraining;
use App\Filament\Resources\Trainings\Pages\EditTraining;
use App\Filament\Resources\Trainings\Pages\ListTrainings;
use App\Filament\Resources\Trainings\RelationManagers\SessionsRelationManager;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\Venue;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrainingAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function programmeData(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Synthetic Published Programme', 'slug' => 'synthetic-published-programme',
            'training_category_id' => TrainingCategory::factory()->create()->id,
            'short_description' => 'A synthetic programme for publication verification.',
            'description' => '<p>A full synthetic description.</p>', 'delivery_type' => 'physical',
            'duration_minutes' => 480, 'default_capacity' => 20, 'fee_cents' => '451.23',
            'promotional_fee_cents' => '400.01', 'status' => 'published', 'is_featured' => true,
        ], $overrides);
    }

    public function test_training_administrator_can_create_and_publish_a_programme_with_exact_myr_pricing(): void
    {
        $this->actingAs($this->staff(StaffRole::TrainingAdministrator));
        Livewire::test(CreateTraining::class)->fillForm($this->programmeData())->call('create')->assertHasNoFormErrors()->assertRedirect();
        $training = Training::sole();
        $this->assertSame(TrainingStatus::Published, $training->status);
        $this->assertSame(45123, $training->fee_cents);
        $this->assertSame(40001, $training->promotional_fee_cents);
        $this->assertNotNull($training->published_at);
        $this->assertNotEmpty($training->public_id);
        $this->get('/trainings')->assertOk()->assertSee('Synthetic Published Programme');
        $this->get('/')->assertOk()->assertSee('Synthetic Published Programme');
        $this->assertDatabaseHas('audit_logs', ['event' => 'catalogue.created', 'subject_type' => Training::class, 'subject_id' => $training->id]);
    }

    public function test_publication_actions_control_visibility_without_recreating_the_programme(): void
    {
        $this->actingAs($this->staff());
        $training = Training::factory()->create(['title' => 'Publication Lifecycle Programme']);
        $this->get('/trainings/'.$training->slug)->assertNotFound();
        Livewire::test(ListTrainings::class)->callAction(TestAction::make('publish')->table($training))->assertHasNoFormErrors();
        $this->get('/trainings/'.$training->slug)->assertOk();
        Livewire::test(ListTrainings::class)->callAction(TestAction::make('unpublish')->table($training))->assertHasNoFormErrors();
        $this->assertSame(TrainingStatus::Draft, $training->fresh()->status);
        $this->get('/trainings/'.$training->slug)->assertNotFound();
        Livewire::test(ListTrainings::class)->callAction(TestAction::make('archive')->table($training))->assertHasNoFormErrors();
        $this->assertSame(TrainingStatus::Archived, $training->fresh()->status);
        $this->assertDatabaseCount('trainings', 1);
    }

    public function test_editing_training_preserves_system_identifier_and_saves_changed_fields(): void
    {
        $this->actingAs($this->staff());
        $training = Training::factory()->create(['description' => '<p>Existing content.</p>']);
        $publicId = $training->public_id;
        Livewire::test(EditTraining::class, ['record' => $training->id])
            ->fillForm(['title' => 'Updated Programme Title', 'fee_cents' => '612.34', 'status' => 'published'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('Updated Programme Title', $training->fresh()->title);
        $this->assertSame(61234, $training->fresh()->fee_cents);
        $this->assertSame($publicId, $training->fresh()->public_id);
        $this->get('/trainings/'.$training->slug)->assertOk()->assertSee('Updated Programme Title');
    }

    public function test_training_images_are_validated_and_saved_with_generated_names(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff());
        Livewire::test(CreateTraining::class)->fillForm($this->programmeData([
            'thumbnail_path' => $this->imageUpload('original-name.png'), 'cover_path' => $this->imageUpload('cover-name.png'),
        ]))->call('create')->assertHasNoFormErrors();
        $training = Training::sole();
        Storage::disk('public')->assertExists([$training->thumbnail_path, $training->cover_path]);
        $this->assertStringStartsWith('trainings/thumbnails/', $training->thumbnail_path);
        $this->assertStringNotContainsString('original-name', $training->thumbnail_path);
    }

    public function test_upload_fields_reject_existing_paths_that_do_not_belong_to_the_record(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('trainings/thumbnails/foreign.png', $this->imageUpload()->getContent());
        $this->actingAs($this->staff());
        Livewire::test(CreateTraining::class)->fillForm($this->programmeData(['thumbnail_path' => ['foreign' => 'trainings/thumbnails/foreign.png']]))
            ->call('create')->assertHasFormErrors(['thumbnail_path']);
        $this->assertDatabaseCount('trainings', 0);
    }

    public static function invalidProgrammeInputs(): array
    {
        return [
            'missing title' => [['title' => ''], 'title'],
            'invalid slug' => [['slug' => '../private'], 'slug'],
            'negative fee' => [['fee_cents' => '-1.00'], 'fee_cents'],
            'excess precision' => [['fee_cents' => '12.345'], 'fee_cents'],
            'promotion above base price' => [['promotional_fee_cents' => '999.00'], 'promotional_fee_cents'],
            'no seats' => [['default_capacity' => 0], 'default_capacity'],
            'missing description' => [['description' => null], 'description'],
        ];
    }

    public function test_malformed_upload_state_returns_validation_feedback_instead_of_an_exception(): void
    {
        $this->actingAs($this->staff());
        foreach (['unexpected-string', ['nested' => ['unexpected' => 'value']]] as $state) {
            Livewire::test(CreateTraining::class)->fillForm($this->programmeData(['thumbnail_path' => $state]))
                ->call('create')->assertHasFormErrors(['thumbnail_path']);
        }
        $this->assertDatabaseCount('trainings', 0);
    }

    #[DataProvider('invalidProgrammeInputs')]
    public function test_invalid_programmes_are_not_persisted(array $changes, string $field): void
    {
        $this->actingAs($this->staff());
        Livewire::test(CreateTraining::class)->fillForm($this->programmeData($changes))->call('create')->assertHasFormErrors([$field]);
        $this->assertDatabaseCount('trainings', 0);
    }

    public static function nonManagingRoles(): array
    {
        return [
            'registration staff' => [StaffRole::RegistrationStaff],
            'finance staff' => [StaffRole::FinanceStaff],
            'participant' => [StaffRole::Participant],
        ];
    }

    #[DataProvider('nonManagingRoles')]
    public function test_roles_without_training_management_cannot_create_edit_or_preview(StaffRole $role): void
    {
        $training = Training::factory()->create();
        $this->actingAs($this->staff($role));
        $this->get('/admin/trainings/create')->assertForbidden();
        $this->get('/admin/trainings/'.$training->id.'/edit')->assertForbidden();
        $this->get('/training-preview/'.$training->id)->assertForbidden();
        Livewire::test(CreateTraining::class)->assertForbidden();
        Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $training, 'pageClass' => EditTraining::class])->assertForbidden();
    }

    public function test_registration_staff_cannot_forge_a_publication_action_on_the_read_only_list(): void
    {
        $training = Training::factory()->create();
        $this->actingAs($this->staff(StaffRole::RegistrationStaff));
        Livewire::test(ListTrainings::class)
            ->call('mountAction', 'publish', [], ['table' => true, 'recordKey' => (string) $training->id])
            ->call('callMountedAction');
        $this->assertSame(TrainingStatus::Draft, $training->fresh()->status);
    }

    public function test_staff_preview_is_protected_and_never_makes_drafts_public(): void
    {
        $training = Training::factory()->create();
        $this->get('/training-preview/'.$training->id)->assertRedirect('/admin/login');
        $this->actingAs($this->staff(StaffRole::TrainingAdministrator))->get('/training-preview/'.$training->id)
            ->assertOk()->assertSee('Staff preview')->assertHeader('Cache-Control', 'no-store, private')->assertSee('noindex, nofollow');
        $this->get('/trainings/'.$training->slug)->assertNotFound();
    }

    public function test_training_manager_can_add_multiple_sessions_to_the_same_programme(): void
    {
        $this->actingAs($this->staff());
        $training = Training::factory()->create();
        $venue = Venue::factory()->create();
        foreach (['2026-11-16', '2026-11-23'] as $date) {
            Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $training, 'pageClass' => EditTraining::class])
                ->callAction(TestAction::make('create')->table(), data: [
                    'starts_at' => $date.' 09:00:00', 'ends_at' => $date.' 17:00:00',
                    'registration_deadline' => '2026-11-10 17:00:00', 'venue_id' => $venue->id,
                    'capacity' => 18, 'fee_cents' => '321.09', 'status' => 'open',
                ])->assertHasNoFormErrors();
        }
        $this->assertSame(2, $training->sessions()->count());
        $session = $training->sessions()->orderBy('starts_at')->firstOrFail();
        $this->assertSame(32109, $session->fee_cents);
        $this->assertSame('01:00', $session->starts_at->format('H:i'));
        $this->assertDatabaseCount('trainings', 1);
    }

    public function test_duplicate_slugs_are_rejected_by_the_form(): void
    {
        Training::factory()->create(['slug' => 'already-used']);
        $this->actingAs($this->staff());
        Livewire::test(CreateTraining::class)->fillForm($this->programmeData(['slug' => 'already-used']))->call('create')->assertHasFormErrors(['slug' => 'unique']);
        $this->assertDatabaseCount('trainings', 1);
    }

    public function test_session_capacity_cannot_be_reduced_below_existing_reservations(): void
    {
        $session = TrainingSession::factory()->create(['capacity' => 10]);
        Registration::factory()->for($session, 'session')->create(['status' => 'confirmed', 'seat_count' => 6]);
        $this->actingAs($this->staff());
        Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $session->training, 'pageClass' => EditTraining::class])
            ->callAction(TestAction::make('edit')->table($session), data: ['capacity' => 5])
            ->assertHasFormErrors(['capacity']);
        $this->assertSame(10, $session->fresh()->capacity);
    }

    public function test_invalid_session_dates_are_rejected_before_database_constraints_run(): void
    {
        $training = Training::factory()->create();
        $this->actingAs($this->staff());
        Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $training, 'pageClass' => EditTraining::class])
            ->callAction(TestAction::make('create')->table(), data: [
                'starts_at' => '2026-11-16 09:00:00', 'ends_at' => '2026-11-16 08:00:00',
                'registration_deadline' => '2026-11-17 09:00:00', 'capacity' => 20, 'status' => 'open',
            ])->assertHasFormErrors(['ends_at', 'registration_deadline']);
        $this->assertDatabaseCount('training_sessions', 0);
    }
}
