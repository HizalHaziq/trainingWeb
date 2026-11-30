<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Registration;
use App\Models\SeatReservation;
use App\Models\SiteSetting;
use App\Models\Training;
use App\Models\TrainingSession;
use Database\Seeders\PublicCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_features_published_programmes_and_their_categories(): void
    {
        $visible = Training::factory()->create(['title' => 'Published Workplace Learning', 'status' => 'published', 'is_featured' => true]);
        TrainingSession::factory()->for($visible)->create();
        Training::factory()->create(['title' => 'Private Draft Programme', 'is_featured' => true]);
        $this->get('/')->assertOk()->assertSee('Published Workplace Learning')->assertSee($visible->category->name)
            ->assertDontSee('Private Draft Programme')->assertSee('Plan around your schedule');
    }

    public function test_only_active_banners_inside_their_publication_window_are_shown(): void
    {
        $this->freezeTime();
        Banner::factory()->create(['title' => 'Visible Banner', 'starts_at' => now()->subDay(), 'expires_at' => now()->addDay()]);
        Banner::factory()->create(['title' => 'Disabled Banner', 'is_active' => false]);
        Banner::factory()->create(['title' => 'Expired Banner', 'expires_at' => now()->subSecond()]);
        Banner::factory()->create(['title' => 'Future Banner', 'starts_at' => now()->addDay()]);
        Banner::factory()->create(['title' => 'Private Linked Banner', 'training_id' => Training::factory()->create()->id]);
        $this->get('/')->assertOk()->assertSee('Visible Banner')->assertDontSee('Disabled Banner')
            ->assertDontSee('Expired Banner')->assertDontSee('Future Banner')->assertDontSee('Private Linked Banner');
    }

    public function test_homepage_uses_a_useful_fallback_hero_without_banners(): void
    {
        $this->get('/')->assertOk()
            ->assertSeeText('Develop your skills through professional training.')
            ->assertSee('Explore Training Programmes')
            ->assertSee('View Training Schedule')
            ->assertSee('Search programmes')
            ->assertSee('images/home/hero-workshop-desktop.avif', false)
            ->assertSee('images/home/hero-workshop-desktop.webp', false)
            ->assertSee('images/home/hero-workshop-mobile.webp', false)
            ->assertSee('images/home/support-transport-seminar.webp', false)
            ->assertSee('images/home/support-road-engineering.webp', false);
    }

    public function test_banner_order_and_safe_links_are_rendered_from_database_records(): void
    {
        Banner::factory()->create(['title' => 'Second Visible Banner', 'sort_order' => 20, 'cta_url' => 'javascript:alert("synthetic-link")']);
        Banner::factory()->create(['title' => 'First Visible Banner', 'sort_order' => 10, 'cta_url' => '/trainings?category=safety']);
        $this->get('/')->assertOk()->assertSeeInOrder(['First Visible Banner', 'Second Visible Banner'])
            ->assertSee('/trainings?category=safety', false)->assertDontSee('javascript:alert("synthetic-link")', false);
    }

    public function test_company_introduction_is_database_driven_and_escaped(): void
    {
        $text = 'Synthetic introduction <script>alert("company")</script>';
        SiteSetting::create(['key' => 'company.about', 'value' => $text]);
        $this->get('/')->assertOk()->assertSee(e($text), false)->assertDontSee($text, false);
        $this->get('/information/privacy')->assertOk()->assertSee('Privacy information');
        $this->get('/information/terms')->assertOk()->assertSee('Terms of use');
        $this->get('/information/unknown')->assertNotFound();
    }

    public function test_demonstration_seeder_is_repeatable_and_labels_every_sample(): void
    {
        Storage::fake('public');
        $this->seed(PublicCatalogueSeeder::class);
        $this->seed(PublicCatalogueSeeder::class);
        $this->assertDatabaseCount('trainings', 6);
        $this->assertDatabaseCount('training_sessions', 12);
        $this->assertDatabaseCount('banners', 2);
        $this->assertSame(6, Training::where('is_demo', true)->count());
        Storage::disk('public')->assertExists('demo/workplace-training.webp');
        $this->get('/trainings/working-at-height')->assertOk()->assertSee('Working at Height Safety Training');
    }

    public function test_registration_coming_soon_is_read_only_and_scopes_the_selected_session(): void
    {
        $training = Training::factory()->create(['status' => 'published']);
        $session = TrainingSession::factory()->for($training)->create();
        $foreign = TrainingSession::factory()->create();
        $this->get(route('trainings.registration-coming-soon', ['slug' => $training->slug, 'session' => $session->id]))
            ->assertOk()->assertSee('Registration is not open yet')->assertSee('No application, seat reservation or payment has been created.');
        $this->assertDatabaseCount('registrations', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->get(route('trainings.registration-coming-soon', ['slug' => $training->slug, 'session' => $foreign->id]))->assertNotFound();
        $this->get('/trainings/'.$training->slug.'/registration-coming-soon?session[]=1')->assertNotFound();
    }

    public function test_portal_brand_and_saved_provider_identity_reject_unsafe_logo_urls(): void
    {
        SiteSetting::create(['key' => 'company.name', 'value' => 'Saved Company <script>alert("name")</script>', 'group' => 'company']);
        SiteSetting::create(['key' => 'company.logo', 'value' => 'javascript:alert("logo")', 'group' => 'company']);
        $this->get('/')->assertOk()->assertSee('MIROS Training Portal')->assertSee(e('Saved Company <script>alert("name")</script>'), false)
            ->assertDontSee('javascript:alert("logo")', false)->assertDontSee('<script>alert("name")</script>', false);
    }

    public function test_managed_banner_carousel_controls_only_appear_for_multiple_slides(): void
    {
        Banner::factory()->create();
        $this->get('/')->assertOk()->assertDontSee('aria-label="Previous training update"', false);
        Banner::factory()->create();
        $this->get('/')->assertOk()->assertSee('aria-label="Previous training update"', false)
            ->assertSee('aria-label="Next training update"', false)->assertSee('Choose a training update');
    }

    public function test_confirmation_displays_a_literal_malaysia_deadline_and_readable_status(): void
    {
        $registration = Registration::factory()->create(['status' => 'awaiting_payment']);
        SeatReservation::create(['registration_id' => $registration->id,
            'training_session_id' => $registration->training_session_id, 'seat_count' => 1, 'status' => 'held', 'expires_at' => '2026-11-14 17:30:00']);
        $this->actingAs($registration->user)->get(route('trainings.registration-confirmation', $registration->reference))
            ->assertOk()->assertSee('15 Nov 2026, 01:30 MYT')->assertSee('Awaiting payment')
            ->assertDontSee('Nov2026+08')->assertDontSee('Awaiting_payment');
    }

    public function test_training_detail_shows_coherent_closed_badges_for_past_deadline_sessions_and_photographic_cover_fallback(): void
    {
        $training = Training::factory()->published()->create([
            'cover_path' => null,
            'thumbnail_path' => null,
        ]);

        TrainingSession::factory()->for($training)->create([
            'status' => 'open',
            'capacity' => 24,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(3),
            'registration_deadline' => now()->subDay(),
        ]);

        $this->get(route('trainings.show', $training->slug))
            ->assertOk()
            ->assertSee('images/home/support-', false)
            ->assertSee('Registration closed')
            ->assertDontSee('24 seats available');
    }

    public function test_banner_carousel_does_not_apply_lazy_loading_or_premature_x_init_fallback_to_hidden_slides(): void
    {
        Banner::factory()->count(2)->create();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('loading="lazy"', false)
            ->assertSee('decoding="async"', false);
    }
}
