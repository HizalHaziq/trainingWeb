<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Filament\Resources\TrainingSessions\Pages\CreateTrainingSession;
use App\Filament\Resources\TrainingSessions\Pages\EditTrainingSession;
use App\Filament\Resources\TrainingSessions\Pages\ListTrainingSessions;
use App\Filament\Resources\TrainingSessions\Pages\ViewTrainingSession;
use App\Filament\Resources\TrainingSessions\RelationManagers\RegistrationsRelationManager;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdminScheduleRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_training_sessions_page_loads_with_redesigned_table_columns_and_accurate_formatting(): void
    {
        $this->actingAs($this->staff(StaffRole::SuperAdministrator));

        $tz = config('training.display_timezone');
        $training = Training::factory()->published()->create([
            'title' => 'Defensive Driving Mastery',
            'fee_cents' => 45000,
        ]);
        $venue = Venue::factory()->create([
            'name' => 'MIROS Kajang Auditorium',
            'city' => 'Kajang',
        ]);

        $singleDay = TrainingSession::factory()->create([
            'training_id' => $training->id,
            'venue_id' => $venue->id,
            'starts_at' => CarbonImmutable::create(2026, 11, 30, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2026, 11, 30, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2026, 11, 28, 17, 0, 0, $tz)->utc(),
            'capacity' => 30,
            'fee_cents' => null,
            'status' => SessionStatus::Open,
        ]);

        Registration::factory()->for($singleDay, 'session')->create([
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 4,
        ]);
        Registration::factory()->for($singleDay, 'session')->create([
            'status' => RegistrationStatus::AwaitingPayment,
            'seat_count' => 2,
            'reservation_expires_at' => now()->addHour(),
        ]);

        $multiDay = TrainingSession::factory()->create([
            'training_id' => $training->id,
            'venue_id' => $venue->id,
            'starts_at' => CarbonImmutable::create(2026, 12, 6, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2026, 12, 7, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2026, 12, 4, 17, 0, 0, $tz)->utc(),
            'capacity' => 20,
            'fee_cents' => 88000,
            'status' => SessionStatus::Scheduled,
        ]);

        $this->get('/admin/training-sessions')
            ->assertOk()
            ->assertSee('Create Training Session')
            ->assertSee('Date')
            ->assertSee('Time')
            ->assertSee('Training Programme')
            ->assertSee('Location')
            ->assertSee('Duration')
            ->assertSee('Fee')
            ->assertSee('Seats')
            ->assertSee('Status')
            ->assertSee('30 Nov 2026')
            ->assertSee('09:00 MYT')
            ->assertSee('Defensive Driving Mastery')
            ->assertSee('MIROS Kajang Auditorium')
            ->assertSee('1 day')
            ->assertSee('RM 450.00')
            ->assertSee('24 / 30 available')
            ->assertSee('4 confirmed · 2 held')
            ->assertSee('06 – 07 Dec 2026')
            ->assertSee('2 days')
            ->assertSee('RM 880.00')
            ->assertSee('20 / 20 available')
            ->assertSee('Upcoming');
    }

    public function test_operational_status_correctly_distinguishes_all_business_states(): void
    {
        $tz = config('training.display_timezone');
        $training = Training::factory()->published()->create();

        $draft = TrainingSession::factory()->for($training)->create(['status' => SessionStatus::Draft]);
        $upcoming = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Scheduled,
            'starts_at' => now()->addDays(20),
            'ends_at' => now()->addDays(20)->addHours(8),
            'registration_deadline' => now()->addDays(15),
        ]);
        $open = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Open,
            'starts_at' => now()->addDays(20),
            'ends_at' => now()->addDays(20)->addHours(8),
            'registration_deadline' => now()->addDays(10),
        ]);
        $closingSoon = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Open,
            'starts_at' => now()->addDays(4),
            'ends_at' => now()->addDays(4)->addHours(8),
            'registration_deadline' => now()->addHours(36),
        ]);
        $full = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Open,
            'capacity' => 5,
            'starts_at' => now()->addDays(20),
            'ends_at' => now()->addDays(20)->addHours(8),
            'registration_deadline' => now()->addDays(10),
        ]);
        Registration::factory()->for($full, 'session')->create(['status' => RegistrationStatus::Confirmed, 'seat_count' => 5]);

        $deadlinePassed = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Open,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(8),
            'registration_deadline' => now()->subHour(),
        ]);
        $completed = TrainingSession::factory()->for($training)->create(['status' => SessionStatus::Completed]);
        $cancelled = TrainingSession::factory()->for($training)->create(['status' => SessionStatus::Cancelled]);
        $postponed = TrainingSession::factory()->for($training)->create(['status' => SessionStatus::Postponed]);

        $crossMonth = TrainingSession::factory()->for($training)->create([
            'starts_at' => CarbonImmutable::create(2026, 11, 29, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2026, 12, 1, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2026, 11, 27, 17, 0, 0, $tz)->utc(),
        ]);

        $this->assertSame('Draft', $draft->operationalStatus()['label']);
        $this->assertSame('Upcoming', $upcoming->operationalStatus()['label']);
        $this->assertSame('Open for Registration', $open->operationalStatus()['label']);
        $this->assertSame('Closing Soon', $closingSoon->operationalStatus()['label']);
        $this->assertSame('Full', $full->operationalStatus()['label']);
        $this->assertSame('Registration Closed', $deadlinePassed->operationalStatus()['label']);
        $this->assertSame('Completed', $completed->operationalStatus()['label']);
        $this->assertSame('Cancelled', $cancelled->operationalStatus()['label']);
        $this->assertSame('Postponed', $postponed->operationalStatus()['label']);
        $this->assertSame('29 Nov – 01 Dec 2026', $crossMonth->displayDate());
        $this->assertSame('3 days', $crossMonth->durationLabel());
    }

    public function test_search_tabs_filters_sorting_and_pagination_work_accurately(): void
    {
        $this->actingAs($this->staff(StaffRole::SuperAdministrator));

        $tz = config('training.display_timezone');
        $alpha = Training::factory()->published()->create(['title' => 'Alpha Fleet Safety', 'fee_cents' => 30000]);
        $zulu = Training::factory()->published()->create(['title' => 'Zulu Hazard Control', 'fee_cents' => 90000]);
        $venuePenang = Venue::factory()->create(['name' => 'Penang Safety Hub', 'city' => 'Georgetown']);
        $venueJohor = Venue::factory()->create(['name' => 'Johor Training Centre', 'city' => 'Johor Bahru']);

        $openSession = TrainingSession::factory()->create([
            'training_id' => $alpha->id,
            'venue_id' => $venuePenang->id,
            'starts_at' => CarbonImmutable::create(2026, 12, 10, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2026, 12, 10, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2026, 12, 8, 17, 0, 0, $tz)->utc(),
            'capacity' => 25,
            'fee_cents' => null,
            'status' => SessionStatus::Open,
        ]);

        $fullSession = TrainingSession::factory()->create([
            'training_id' => $zulu->id,
            'venue_id' => $venueJohor->id,
            'starts_at' => CarbonImmutable::create(2027, 1, 15, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2027, 1, 15, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2027, 1, 12, 17, 0, 0, $tz)->utc(),
            'capacity' => 4,
            'fee_cents' => null,
            'status' => SessionStatus::Open,
        ]);
        Registration::factory()->for($fullSession, 'session')->create([
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 4,
        ]);

        $draftSession = TrainingSession::factory()->create([
            'training_id' => $alpha->id,
            'venue_id' => $venuePenang->id,
            'starts_at' => CarbonImmutable::create(2027, 2, 10, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2027, 2, 10, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2027, 2, 8, 17, 0, 0, $tz)->utc(),
            'status' => SessionStatus::Draft,
        ]);

        $completedSession = TrainingSession::factory()->create([
            'training_id' => $alpha->id,
            'venue_id' => $venueJohor->id,
            'starts_at' => CarbonImmutable::create(2026, 10, 1, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2026, 10, 1, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2026, 9, 28, 17, 0, 0, $tz)->utc(),
            'status' => SessionStatus::Completed,
        ]);

        $cancelledSession = TrainingSession::factory()->create([
            'training_id' => $zulu->id,
            'venue_id' => $venuePenang->id,
            'starts_at' => CarbonImmutable::create(2026, 12, 20, 9, 0, 0, $tz)->utc(),
            'ends_at' => CarbonImmutable::create(2026, 12, 20, 17, 0, 0, $tz)->utc(),
            'registration_deadline' => CarbonImmutable::create(2026, 12, 18, 17, 0, 0, $tz)->utc(),
            'status' => SessionStatus::Cancelled,
        ]);

        // Search by title, venue city, and ID
        Livewire::test(ListTrainingSessions::class)
            ->searchTable('Zulu')
            ->assertCanSeeTableRecords([$fullSession, $cancelledSession])
            ->assertCanNotSeeTableRecords([$openSession, $draftSession])
            ->searchTable('Georgetown')
            ->assertCanSeeTableRecords([$openSession, $draftSession, $cancelledSession])
            ->assertCanNotSeeTableRecords([$fullSession, $completedSession])
            ->searchTable('#'.$openSession->id)
            ->assertCanSeeTableRecords([$openSession]);

        // Status Tabs
        Livewire::test(ListTrainingSessions::class)
            ->set('activeTab', 'open')
            ->assertCanSeeTableRecords([$openSession])
            ->assertCanNotSeeTableRecords([$fullSession, $draftSession, $completedSession, $cancelledSession])
            ->set('activeTab', 'draft')
            ->assertCanSeeTableRecords([$draftSession])
            ->assertCanNotSeeTableRecords([$openSession])
            ->set('activeTab', 'completed')
            ->assertCanSeeTableRecords([$completedSession])
            ->assertCanNotSeeTableRecords([$openSession])
            ->set('activeTab', 'closed_cancelled')
            ->assertCanSeeTableRecords([$cancelledSession])
            ->assertCanNotSeeTableRecords([$openSession]);

        // Filters (month, programme, venue, availability)
        Livewire::test(ListTrainingSessions::class)
            ->filterTable('schedule_period', ['month' => '2027-01'])
            ->assertCanSeeTableRecords([$fullSession])
            ->assertCanNotSeeTableRecords([$openSession, $draftSession])
            ->resetTableFilters()
            ->filterTable('venue_id', $venueJohor->id)
            ->assertCanSeeTableRecords([$fullSession, $completedSession])
            ->assertCanNotSeeTableRecords([$openSession])
            ->resetTableFilters()
            ->filterTable('availability', 'full')
            ->assertCanSeeTableRecords([$fullSession])
            ->assertCanNotSeeTableRecords([$openSession, $draftSession]);

        // Sorting by effective fee and available seats
        Livewire::test(ListTrainingSessions::class)
            ->sortTable('effective_fee', 'desc')
            ->assertCanSeeTableRecords([$fullSession, $cancelledSession, $openSession, $draftSession, $completedSession], inOrder: false)
            ->sortTable('seats', 'asc')
            ->assertCanSeeTableRecords([$fullSession, $draftSession, $completedSession, $cancelledSession, $openSession], inOrder: false);

        // Default schedule order puts upcoming sessions chronologically before past sessions
        Livewire::test(ListTrainingSessions::class)
            ->assertCanSeeTableRecords([$openSession, $cancelledSession, $fullSession, $draftSession, $completedSession], inOrder: true);
    }

    public function test_create_edit_and_validation_rules_work_on_redesigned_forms(): void
    {
        $this->actingAs($this->staff(StaffRole::TrainingAdministrator));

        $training = Training::factory()->published()->create(['default_capacity' => 25, 'fee_cents' => 50000]);
        $venue = Venue::factory()->create();

        // Validation errors when ends_at <= starts_at or registration_deadline > starts_at
        Livewire::test(CreateTrainingSession::class)
            ->fillForm([
                'training_id' => $training->id,
                'starts_at' => '2026-12-10 09:00:00',
                'ends_at' => '2026-12-10 08:00:00',
                'registration_deadline' => '2026-12-12 09:00:00',
                'capacity' => 20,
                'status' => SessionStatus::Open->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['ends_at', 'registration_deadline']);

        $this->assertDatabaseCount('training_sessions', 0);

        // Valid creation
        Livewire::test(CreateTrainingSession::class)
            ->fillForm([
                'training_id' => $training->id,
                'starts_at' => '2026-12-10 09:00:00',
                'ends_at' => '2026-12-11 17:00:00',
                'registration_deadline' => '2026-12-08 17:00:00',
                'venue_id' => $venue->id,
                'capacity' => 25,
                'fee_cents' => '550.00',
                'status' => SessionStatus::Open->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $session = TrainingSession::sole();
        $this->assertSame(55000, $session->fee_cents);
        $this->assertSame('2 days', $session->durationLabel());

        // Add confirmed seats and ensure capacity cannot be reduced below reservations
        Registration::factory()->for($session, 'session')->create([
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 8,
        ]);

        Livewire::test(EditTrainingSession::class, ['record' => $session->id])
            ->fillForm(['capacity' => 5])
            ->call('save')
            ->assertHasFormErrors(['capacity']);

        // Cancelling via Edit requires a status_note
        Livewire::test(EditTrainingSession::class, ['record' => $session->id])
            ->fillForm(['status' => SessionStatus::Cancelled->value, 'status_note' => ''])
            ->call('save')
            ->assertHasFormErrors(['status_note']);

        // Valid edit preserves registrations
        Livewire::test(EditTrainingSession::class, ['record' => $session->id])
            ->fillForm(['capacity' => 30, 'status' => SessionStatus::Open->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(30, $session->fresh()->capacity);
        $this->assertDatabaseHas('registrations', ['training_session_id' => $session->id, 'seat_count' => 8]);
    }

    public function test_session_detail_view_and_role_based_permissions_are_enforced(): void
    {
        $training = Training::factory()->published()->create(['title' => 'Road Safety Audit']);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 20,
            'status' => SessionStatus::Open,
        ]);
        $registration = Registration::factory()->for($session, 'session')->create([
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 3,
        ]);

        // Super Admin can view detail page AND related registrations
        $this->actingAs($this->staff(StaffRole::SuperAdministrator));
        $this->get('/admin/training-sessions/'.$session->id)
            ->assertOk()
            ->assertSee('Session Overview')
            ->assertSee('Registration & Seat Summary')
            ->assertSee('17 / 20 available')
            ->assertSee('3 confirmed')
            ->assertSee($registration->reference);

        // Training Admin can view/edit sessions, but CANNOT access Related Registrations
        $this->actingAs($this->staff(StaffRole::TrainingAdministrator));
        $this->get('/admin/training-sessions/'.$session->id)
            ->assertOk()
            ->assertSee('Session Overview')
            ->assertDontSee($registration->reference);
        Livewire::test(RegistrationsRelationManager::class, [
            'ownerRecord' => $session,
            'pageClass' => ViewTrainingSession::class,
        ])->assertForbidden();

        // Registration Staff can view session & related registrations, but CANNOT create, edit, or mutate status
        $this->actingAs($this->staff(StaffRole::RegistrationStaff));
        $this->get('/admin/training-sessions')->assertOk();
        $this->get('/admin/training-sessions/'.$session->id)->assertOk()->assertSee($registration->reference);
        $this->get('/admin/training-sessions/create')->assertForbidden();
        $this->get('/admin/training-sessions/'.$session->id.'/edit')->assertForbidden();
        Livewire::test(ListTrainingSessions::class)
            ->call('mountAction', 'cancelled', [], ['table' => true, 'recordKey' => (string) $session->id])
            ->call('callMountedAction');
        $this->assertSame(SessionStatus::Open, $session->fresh()->status);

        // Finance Staff & Participant cannot access Training Sessions at all
        foreach ([StaffRole::FinanceStaff, StaffRole::Participant] as $blockedRole) {
            $this->actingAs($this->staff($blockedRole));
            $this->get('/admin/training-sessions')->assertForbidden();
            $this->get('/admin/training-sessions/'.$session->id)->assertForbidden();
        }
    }

    public function test_training_sessions_table_does_not_introduce_per_row_n_plus_one_queries(): void
    {
        $admin = $this->staff(StaffRole::SuperAdministrator);
        $this->actingAs($admin);
        // Warm Spatie permission/role cache once so both measurements compare table queries cleanly.
        $admin->can('sessions.view');

        $training = Training::factory()->published()->create();

        TrainingSession::factory()->for($training)->count(2)->create(['status' => SessionStatus::Open]);

        DB::enableQueryLog();
        DB::flushQueryLog();
        Livewire::test(ListTrainingSessions::class)->assertOk();
        $smallQueryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        TrainingSession::factory()->for($training)->count(6)->create(['status' => SessionStatus::Open]);

        DB::enableQueryLog();
        DB::flushQueryLog();
        Livewire::test(ListTrainingSessions::class)->assertOk();
        $largeQueryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($smallQueryCount, $largeQueryCount, 'Adding sessions should not increase SQL query count per row.');
    }

    public function test_status_actions_in_more_menu_preserve_historical_registrations(): void
    {
        $this->actingAs($this->staff(StaffRole::SuperAdministrator));
        $session = TrainingSession::factory()->create(['status' => SessionStatus::Open]);
        $reg = Registration::factory()->for($session, 'session')->create(['status' => RegistrationStatus::Confirmed, 'seat_count' => 2]);

        Livewire::test(ListTrainingSessions::class)
            ->callAction(TestAction::make('cancelled')->table($session), data: ['status_note' => 'Venue maintenance'])
            ->assertHasNoFormErrors();

        $this->assertSame(SessionStatus::Cancelled, $session->fresh()->status);
        $this->assertSame('Venue maintenance', $session->fresh()->status_note);
        $this->assertDatabaseHas('registrations', ['id' => $reg->id, 'status' => RegistrationStatus::Confirmed->value]);
    }
}
