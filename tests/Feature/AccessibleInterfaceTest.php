<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Widgets\WorkQueue;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationVerificationToken;
use App\Models\Training;
use App\Models\TrainingSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AccessibleInterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    #[TestWith(['/my-certificates', 'array'])]
    #[TestWith(['/my-certificates', 'log'])]
    public function test_certificate_access_discloses_unavailable_email_and_keeps_verification(string $path, string $mailer): void
    {
        config(['mail.default' => $mailer]);

        $this->get($path)->assertOk()
            ->assertSee('Automated email delivery is currently unavailable')
            ->assertSee('No email is delivered')
            ->assertSee('Request secure access')
            ->assertSessionMissing('verified_status_email');
    }

    public function test_course_card_prefers_an_open_date_over_an_earlier_closed_session(): void
    {
        $training = Training::factory()->published()->create(['is_featured' => true]);
        $closed = TrainingSession::factory()->for($training)->create([
            'status' => 'closed', 'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(8), 'registration_deadline' => now()->addDays(5),
        ]);
        $open = TrainingSession::factory()->for($training)->create([
            'status' => 'open', 'starts_at' => now()->addDays(20), 'fee_cents' => 23456,
            'ends_at' => now()->addDays(20)->addHours(8), 'registration_deadline' => now()->addDays(15),
        ]);

        $response = $this->get('/')->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $card = (new \DOMXPath($document))->query('//article[contains(concat(" ", normalize-space(@class), " "), " training-card ")]')->item(0)->textContent;

        $this->assertStringContainsString($open->starts_at->timezone(config('training.display_timezone'))->format('d M Y'), $card);
        $this->assertStringContainsString('RM 234.56', $card);
        $this->assertStringNotContainsString($closed->starts_at->timezone(config('training.display_timezone'))->format('d M Y'), $card);
    }

    public function test_certificate_access_link_sets_the_verified_email_and_cannot_be_reused(): void
    {
        RegistrationVerificationToken::create([
            'email' => 'accessible-participant@example.test',
            'token' => 'synthetic-certificate-access-token',
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->get(route('certificates.my.verify', ['token' => 'synthetic-certificate-access-token']))
            ->assertRedirect(route('certificates.my'))
            ->assertSessionHas('verified_certificate_access.email', 'accessible-participant@example.test')
            ->assertSessionMissing('verified_status_email');
        $this->get(route('certificates.my.verify', ['token' => 'synthetic-certificate-access-token']))
            ->assertSessionHas('error');
    }

    public function test_work_queue_counts_pending_reviews_and_excludes_confirmed_registrations(): void
    {
        $this->actingAs($this->staff());
        $session = TrainingSession::factory()->create();
        Registration::factory()->for($session, 'session')->create(['status' => 'pending']);
        Registration::factory()->for($session, 'session')->create(['status' => 'awaiting_approval']);
        Registration::factory()->for($session, 'session')->create(['status' => 'confirmed']);

        Livewire::test(WorkQueue::class)->assertViewHas('items', fn (array $items): bool => collect($items)->firstWhere('label', 'Pending registrations')['count'] === 2);
    }

    public function test_work_queue_shows_only_metrics_and_actions_authorized_for_finance(): void
    {
        $this->actingAs($this->staff(StaffRole::FinanceStaff));
        Payment::factory()->create(['reconciliation_status' => 'flagged']);
        Payment::factory()->create(['reconciliation_status' => 'matched']);
        Participant::factory()->create();

        Livewire::test(WorkQueue::class)
            ->assertSee('Payment issues to review')
            ->assertDontSee('Participant records')
            ->assertDontSee('Pending registrations')
            ->assertViewHas('items', fn (array $items): bool => count($items) === 1 && $items[0]['count'] === 1);
        $this->get('/admin')->assertOk()->assertSee('Payment records')->assertDontSee('Add training programme');
    }

    public function test_work_queue_omits_attendance_and_counts_completions_awaiting_review(): void
    {
        $this->actingAs($this->staff());
        $session = TrainingSession::factory()->create(['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay(), 'registration_deadline' => now()->subDays(3)]);
        $registration = Registration::factory()->for($session, 'session')->create(['status' => 'confirmed']);
        $regPart = $registration->registrationParticipants()->create(['participant_id' => Participant::factory()->create()->id, 'fee_cents' => 100]);
        $regPart->completionRecord()->create([
            'training_session_id' => $session->id,
            'status' => 'awaiting_review',
        ]);

        Livewire::test(WorkQueue::class)
            ->assertDontSee('Attendance to record')
            ->assertViewHas('items', fn (array $items): bool => collect($items)->firstWhere('label', 'Attendance to record') === null
                && collect($items)->firstWhere('label', 'Completions awaiting review')['count'] === 1);
    }

    public function test_course_card_keeps_full_title_date_location_fee_and_availability_visible(): void
    {
        $training = Training::factory()->published()->create(['title' => str_repeat('Readable workplace training ', 5), 'is_featured' => true, 'fee_cents' => 12345, 'promotional_fee_cents' => null]);
        $session = TrainingSession::factory()->for($training)->create(['fee_cents' => 23456, 'starts_at' => now()->addDays(20), 'ends_at' => now()->addDays(20)->addHours(8), 'registration_deadline' => now()->addDays(15)]);

        $this->get('/')->assertOk()->assertSee($training->title)->assertSee($session->venue->city)
            ->assertSee('RM 234.56')->assertSee($session->starts_at->timezone(config('training.display_timezone'))->format('d M Y'))
            ->assertSee('seats available')->assertSee('View details');
    }
}
