<?php

namespace Tests\Feature;

use App\Actions\DuplicateTraining;
use App\Actions\DuplicateTrainingSession;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Enums\TrainingStatus;
use App\Filament\Resources\Trainings\Pages\EditTraining;
use App\Filament\Resources\Trainings\Pages\ListTrainings;
use App\Filament\Resources\Trainings\RelationManagers\SessionsRelationManager;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdvancedTrainingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_duplicate_training_copies_details_and_independent_media_but_no_sessions_or_registrations(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->actingAs($this->staff());
        $path = 'trainings/covers/'.Str::uuid().'.png';
        $pdf = 'trainings/brochures/'.Str::uuid().'.pdf';
        Storage::disk('public')->put($path, $this->imageUpload()->getContent());
        Storage::disk('local')->put($pdf, $this->pdfUpload()->getContent());
        $source = Training::factory()->published()->create(['cover_path' => $path, 'thumbnail_path' => $path, 'brochure_path' => $pdf, 'is_featured' => true]);
        $source->images()->create(['path' => $path, 'alt_text' => 'Synthetic gallery', 'sort_order' => 2]);
        $session = TrainingSession::factory()->for($source)->create();
        Registration::factory()->for($session, 'session')->create();
        $copy = app(DuplicateTraining::class)->handle($source->load('sessions', 'images'));
        $otherCopy = app(DuplicateTraining::class)->handle($source);
        $this->assertSame(TrainingStatus::Draft, $copy->status);
        $this->assertNull($copy->published_at);
        $this->assertFalse($copy->is_featured);
        $this->assertNotSame($source->public_id, $copy->public_id);
        $this->assertNotSame($copy->slug, $otherCopy->slug);
        $this->assertSame($source->description, $copy->description);
        $this->assertSame($source->fee_cents, $copy->fee_cents);
        $this->assertNotSame($source->cover_path, $copy->cover_path);
        $this->assertNotSame($source->brochure_path, $copy->brochure_path);
        Storage::disk('public')->assertExists([$path, $copy->cover_path, $copy->thumbnail_path, $copy->images()->sole()->path]);
        Storage::disk('local')->assertExists([$pdf, $copy->brochure_path]);
        $this->assertSame(Storage::disk('public')->get($path), Storage::disk('public')->get($copy->cover_path));
        $this->assertSame('Synthetic gallery', $copy->images()->sole()->alt_text);
        $this->assertSame(0, $copy->sessions()->count());
        $this->assertDatabaseCount('training_sessions', 1);
        $this->assertDatabaseCount('registrations', 1);
        $this->assertSame(TrainingStatus::Published, $source->fresh()->status);
        $this->get('/trainings/'.$copy->slug)->assertNotFound();
        $this->get('/trainings/'.$source->slug)->assertOk();
    }

    public function test_admin_duplicate_action_handles_long_slugs_and_missing_media(): void
    {
        $this->actingAs($this->staff());
        $source = Training::factory()->create(['slug' => str_repeat('a', 255), 'cover_path' => 'demo/missing.webp']);
        Livewire::test(ListTrainings::class)->callAction(TestAction::make('duplicate')->table($source))->assertRedirect();
        $copy = Training::whereKeyNot($source->id)->sole();
        $this->assertLessThanOrEqual(255, strlen($copy->slug));
        $this->assertNull($copy->cover_path);
        $this->assertSame(TrainingStatus::Draft, $copy->status);
    }

    public function test_session_duplicate_is_a_draft_preserving_schedule_prices_and_assignments_without_reservations(): void
    {
        $this->actingAs($this->staff());
        $session = TrainingSession::factory()->create(['fee_cents' => 12345, 'status' => SessionStatus::Open]);
        Registration::factory()->for($session, 'session')->create(['status' => 'confirmed', 'seat_count' => 3]);
        Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $session->training, 'pageClass' => EditTraining::class])
            ->callAction(TestAction::make('duplicate')->table($session))->assertHasNoFormErrors();
        $copy = TrainingSession::whereKeyNot($session->id)->sole();
        $this->assertSame(SessionStatus::Draft, $copy->status);
        $this->assertSame($session->training_id, $copy->training_id);
        $this->assertSame($session->starts_at->timestamp, $copy->starts_at->timestamp);
        $this->assertSame($session->instructor_id, $copy->instructor_id);
        $this->assertSame(12345, $copy->fee_cents);
        $this->assertSame(0, $copy->registrations()->count());
        $this->assertFalse(TrainingSession::upcoming()->whereKey($copy->id)->exists());
        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_schedule_actions_preserve_registrations_and_hide_cancelled_or_postponed_sessions(): void
    {
        $this->actingAs($this->staff());
        $session = TrainingSession::factory()->create(['status' => SessionStatus::Draft]);
        Registration::factory()->for($session, 'session')->create(['status' => 'confirmed']);
        foreach (['open', 'closed', 'cancelled', 'postponed'] as $status) {
            Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $session->training, 'pageClass' => EditTraining::class])
                ->callAction(TestAction::make($status)->table($session), data: in_array($status, ['cancelled', 'postponed']) ? ['status_note' => 'Synthetic private reason'] : [])->assertHasNoFormErrors();
            $this->assertSame($status, $session->fresh()->status->value);
            $this->assertSame(in_array($status, ['open', 'closed']), TrainingSession::upcoming()->whereKey($session->id)->exists());
        }
        $this->assertDatabaseHas('registrations', ['training_session_id' => $session->id, 'status' => 'confirmed']);
    }

    public function test_cancel_requires_a_reason_and_training_edits_keep_existing_schedules(): void
    {
        $this->actingAs($this->staff());
        $session = TrainingSession::factory()->create(['status' => SessionStatus::Open]);
        Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $session->training, 'pageClass' => EditTraining::class])
            ->callAction(TestAction::make('cancelled')->table($session), data: ['status_note' => ''])->assertHasFormErrors(['status_note']);
        Livewire::test(EditTraining::class, ['record' => $session->training_id])->fillForm(['title' => 'Retained schedule programme'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(SessionStatus::Open, $session->fresh()->status);
        $this->assertDatabaseHas('training_sessions', ['id' => $session->id, 'training_id' => $session->training_id]);
    }

    public function test_non_managers_cannot_forge_duplication_or_call_domain_actions(): void
    {
        $session = TrainingSession::factory()->create();
        $this->actingAs($this->staff(StaffRole::RegistrationStaff));
        Livewire::test(ListTrainings::class)->call('mountAction', 'duplicate', [], ['table' => true, 'recordKey' => (string) $session->training_id])->call('callMountedAction');
        $this->assertDatabaseCount('trainings', 1);
        foreach ([fn () => app(DuplicateTraining::class)->handle($session->training), fn () => app(DuplicateTrainingSession::class)->handle($session)] as $operation) {
            try {
                $operation();
                $this->fail('Unauthorized duplication succeeded.');
            } catch (AuthorizationException) {
                $this->assertDatabaseCount('trainings', 1);
                $this->assertDatabaseCount('training_sessions', 1);
            }
        }
    }

    public function test_failed_media_copy_shows_feedback_and_rolls_back_new_rows_and_files(): void
    {
        $disk = Storage::fake('public');
        $this->actingAs($this->staff());
        $path = 'trainings/covers/'.Str::uuid().'.png';
        $disk->put($path, $this->imageUpload()->getContent());
        $training = Training::factory()->create(['cover_path' => $path, 'thumbnail_path' => $path]);
        $copies = 0;
        $failing = \Mockery::mock($disk);
        $failing->shouldReceive('copy')->twice()->andReturnUsing(function (string $source, string $destination) use ($disk, &$copies): bool {
            return $copies++ === 0 ? $disk->copy($source, $destination) : false;
        });
        Storage::set('public', $failing);
        Livewire::test(ListTrainings::class)->callAction(TestAction::make('duplicate')->table($training))
            ->assertNotified('Programme could not be duplicated');
        $this->assertDatabaseCount('trainings', 1);
        $this->assertSame([$path], $disk->allFiles('trainings'));
        $this->assertSame($path, $training->fresh()->cover_path);
    }
}
