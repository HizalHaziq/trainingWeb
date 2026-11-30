<?php

namespace Tests\Feature;

use App\Livewire\TrainingCatalogue;
use App\Models\Instructor;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class TrainingCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalogue_hides_drafts_archived_future_and_inactive_category_programmes(): void
    {
        Training::factory()->create(['title' => 'Visible Programme', 'status' => 'published']);
        Training::factory()->create(['title' => 'Hidden Draft']);
        Training::factory()->create(['title' => 'Hidden Archived', 'status' => 'archived']);
        Training::factory()->create(['title' => 'Hidden Future', 'status' => 'published', 'published_at' => now()->addDay()]);
        Training::factory()->for(TrainingCategory::factory()->state(['is_active' => false]), 'category')->create(['title' => 'Hidden Category', 'status' => 'published']);
        $this->get('/trainings')->assertOk()->assertSee('Visible Programme')->assertDontSee('Hidden Draft')
            ->assertDontSee('Hidden Archived')->assertDontSee('Hidden Future')->assertDontSee('Hidden Category');
    }

    public function test_search_category_and_location_filters_work_together(): void
    {
        $category = TrainingCategory::factory()->create(['name' => 'Synthetic First Aid', 'slug' => 'synthetic-first-aid']);
        $training = Training::factory()->for($category, 'category')->create(['title' => 'First Aid Workplace Example', 'status' => 'published']);
        TrainingSession::factory()->for($training)->for(Venue::factory()->state(['city' => 'Shah Alam']))->create();
        Training::factory()->create(['title' => 'Different Programme', 'status' => 'published']);
        $this->get('/trainings?q=First+Aid&category=synthetic-first-aid&location=Shah+Alam')->assertOk()->assertSee('First Aid Workplace Example')->assertDontSee('Different Programme');
        Livewire::test(TrainingCatalogue::class)->set('search', 'First Aid')->set('category', $category->slug)->set('location', 'Shah Alam')
            ->assertSee('First Aid Workplace Example')->assertDontSee('Different Programme')
            ->set('location', 'George Town')->assertSee('No programmes found')->assertDontSee('First Aid Workplace Example')
            ->call('clearFilters')->assertSee('Different Programme')->assertSet('search', '')->assertSet('location', '');
    }

    public function test_upcoming_sort_ignores_cancelled_sessions_and_places_unscheduled_programmes_last(): void
    {
        $this->freezeTime();
        $early = Training::factory()->create(['title' => 'Zulu Early Session', 'status' => 'published']);
        $late = Training::factory()->create(['title' => 'Alpha Later Session', 'status' => 'published']);
        Training::factory()->create(['title' => 'Bravo Without Dates', 'status' => 'published']);
        TrainingSession::factory()->for($early)->create(['starts_at' => now()->addDays(5), 'ends_at' => now()->addDays(5)->addHours(8), 'registration_deadline' => now()->addDay()]);
        TrainingSession::factory()->for($late)->create(['starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(10)->addHours(8), 'registration_deadline' => now()->addDay()]);
        TrainingSession::factory()->for($late)->create(['status' => 'cancelled', 'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHours(8), 'registration_deadline' => now()->addDay()]);
        Livewire::test(TrainingCatalogue::class)->assertSeeInOrder(['Zulu Early Session', 'Alpha Later Session', 'Bravo Without Dates'])
            ->set('sort', 'title')->assertSeeInOrder(['Alpha Later Session', 'Bravo Without Dates', 'Zulu Early Session']);
    }

    public function test_newest_sort_uses_publication_dates(): void
    {
        $this->freezeTime();
        Training::factory()->create(['title' => 'Older Published Programme', 'status' => 'published', 'published_at' => now()->subDays(5)]);
        Training::factory()->create(['title' => 'Recently Published Programme', 'status' => 'published', 'published_at' => now()->subDay()]);
        Livewire::test(TrainingCatalogue::class)->set('sort', 'newest')->assertSeeInOrder(['Recently Published Programme', 'Older Published Programme']);
    }

    public function test_pagination_limits_results_and_filter_changes_reset_the_page(): void
    {
        Training::factory()->count(12)->create(['status' => 'published']);
        $component = Livewire::test(TrainingCatalogue::class)->assertSee('1–9')->call('setPage', 2)->assertSee('10–12');
        $component->set('search', 'No Such Programme')->assertSet('paginators.page', 1)->assertSee('No programmes found');
    }

    public function test_query_parameters_are_validated_and_search_does_not_interpret_sql_or_wildcards(): void
    {
        Training::factory()->create(['title' => 'Ordinary Workplace Programme', 'status' => 'published']);
        $this->getJson('/trainings?q[]=invalid')->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/trainings?sort=title%3Bdrop+table+trainings')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->get('/trainings?q=%25')->assertOk()->assertSee('No programmes found');
        $this->get('/trainings?q='.urlencode("' OR 1=1 --"))->assertOk()->assertDontSee('Ordinary Workplace Programme');
        $this->assertDatabaseCount('trainings', 1);
    }

    public function test_details_include_content_sessions_and_sanitized_description(): void
    {
        $training = Training::factory()->create([
            'status' => 'published', 'title' => 'Detailed Training Example',
            'description' => '<p>Public overview</p><script>alert("bad-script")</script><a href="javascript:alert(1)">Bad link</a>',
            'objectives' => 'Recognise workplace risks.', 'learning_outcomes' => 'Identify reporting responsibilities.',
            'target_participants' => 'Synthetic supervisors.', 'prerequisites' => 'No prior experience required.',
        ]);
        TrainingSession::factory()->for($training)->for(Instructor::factory()->state(['name' => 'Synthetic Instructor']))->create();
        $this->get('/trainings/'.$training->slug)->assertOk()->assertSee('Detailed Training Example')->assertSee('Public overview')
            ->assertSee('Training objectives')->assertSee('Learning outcomes')->assertSee('Entry requirements')
            ->assertSee('Synthetic Instructor')->assertSee('Registration deadline')->assertSee('Register for this session')
            ->assertDontSee('<script>alert("bad-script")</script>', false)->assertDontSee('href="javascript:alert(1)"', false);
    }

    public function test_unpublished_detail_and_registration_pages_return_not_found(): void
    {
        $draft = Training::factory()->create();
        $this->get('/trainings/'.$draft->slug)->assertNotFound();
        $this->get('/trainings/'.$draft->slug.'/registration-coming-soon')->assertNotFound();
    }

    public function test_schedule_date_ranges_follow_malaysia_calendar_days(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 28)->setTime(1, 0));
        $training = Training::factory()->create(['status' => 'published']);
        TrainingSession::factory()->for($training)->create([
            'starts_at' => '2026-11-16 14:00:00', 'ends_at' => '2026-11-16 18:00:00',
            'registration_deadline' => '2026-11-14 00:00:00',
        ]);
        $this->get('/trainings/'.$training->slug)->assertOk()->assertSee('16 Nov 2026 – 17 Nov 2026');
    }

    public function test_availability_counts_active_reservations_and_excludes_expired_or_cancelled_ones(): void
    {
        $this->freezeTime();
        $session = TrainingSession::factory()->create(['capacity' => 12]);
        foreach ([
            ['confirmed', 3, null], ['pending', 2, now()->addHour()], ['awaiting_approval', 1, now()->subHour()],
            ['pending', 4, now()->subMinute()], ['cancelled', 5, null],
        ] as [$status, $count, $expiry]) {
            Registration::factory()->for($session, 'session')->create(['status' => $status, 'seat_count' => $count, 'reservation_expires_at' => $expiry]);
        }
        $loaded = TrainingSession::withReservedSeats()->findOrFail($session->id);
        $this->assertSame(6, $loaded->availableSeats());
    }

    public function test_catalogue_relationship_query_count_does_not_grow_per_card(): void
    {
        Training::factory()->has(TrainingSession::factory(), 'sessions')->create(['status' => 'published']);
        Model::preventLazyLoading();
        DB::enableQueryLog();
        $this->get('/trainings')->assertOk();
        $singleCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        Training::factory()->count(8)->has(TrainingSession::factory(), 'sessions')->create(['status' => 'published']);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/trainings')->assertOk();
        $this->assertLessThanOrEqual($singleCount + 2, count(DB::getQueryLog()));
        DB::disableQueryLog();
        Model::preventLazyLoading(false);
    }
}
