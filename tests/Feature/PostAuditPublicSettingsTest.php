<?php

namespace Tests\Feature;

use App\Enums\DeliveryType;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Enums\TrainingStatus;
use App\Filament\Pages\ManageSettings;
use App\Livewire\PublicTrainingRegistration;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\SiteSetting;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PostAuditPublicSettingsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array{Training, TrainingSession}
     */
    private function createPublicCourseAndSession(?string $perTrainingInstructions = null): array
    {
        $category = TrainingCategory::factory()->create(['is_active' => true]);
        $training = Training::factory()->for($category, 'category')->create([
            'status' => TrainingStatus::Published,
            'published_at' => now()->subDay(),
            'is_featured' => true,
            'delivery_type' => DeliveryType::Physical,
            'registration_instructions' => $perTrainingInstructions,
        ]);
        $training->refresh();

        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Open,
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
            'registration_deadline' => now()->addDays(8),
            'capacity' => 15,
        ]);

        return [$training, $session];
    }

    /**
     * @return array{Registration, string}
     */
    private function createConfirmationFixture(TrainingSession $session): array
    {
        $owner = User::factory()->create(['email' => 'settings-owner-'.Str::uuid().'@example.test']);
        $reference = 'REG-2B-'.strtoupper(Str::random(6));

        $registration = Registration::factory()->for($session, 'session')->for($owner, 'user')->create([
            'reference' => $reference,
            'status' => RegistrationStatus::AwaitingPayment,
            'sponsorship' => 'self',
            'seat_count' => 1,
            'total_cents' => 25000,
        ]);

        $participant = Participant::create([
            'user_id' => $owner->id,
            'full_name' => 'Fictional Applicant 2B',
            'email' => 'applicant-'.Str::uuid().'@example.test',
            'phone' => '012-3000999',
        ]);

        RegistrationParticipant::create([
            'registration_id' => $registration->id,
            'participant_id' => $participant->id,
            'fee_cents' => 25000,
        ]);

        return [$registration, $reference];
    }

    public function test_saved_registration_guidance_and_contact_assistance_render_across_public_destinations(): void
    {
        $staff = $this->staff(StaffRole::SuperAdministrator);
        $this->actingAs($staff);

        $guidanceMarker = 'STAGE2B_GUIDANCE_Bring your digital confirmation slip.';
        $contactMarker = 'STAGE2B_CONTACT_Call 03-5555 0199 Monday to Friday 08:30-17:30.';
        $perTrainingMarker = 'STAGE2B_COURSE_SPECIFIC_Safety footwear required for workshop.';

        Livewire::test(ManageSettings::class)
            ->fillForm([
                'company_name' => 'Stage 2B Fictional Training Co',
                'company_email' => 'desk2b@example.test',
                'company_phone' => '+60 3-5555 0199',
                'company_location' => 'Shah Alam, Selangor (Fictional)',
                'company_footer' => 'Practical workplace training.',
                'registration_instructions' => $guidanceMarker,
                'contact_info' => $contactMarker,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        [$training, $session] = $this->createPublicCourseAndSession($perTrainingMarker);
        [, $reference] = $this->createConfirmationFixture($session);

        auth()->logout();

        $this->get('/')
            ->assertOk()
            ->assertSee($contactMarker)
            ->assertSee('desk2b@example.test');

        $this->get(route('registration.status'))
            ->assertOk()
            ->assertSee($contactMarker);

        $this->get(route('trainings.register', ['slug' => $training->slug, 'session' => $session->id]))
            ->assertOk()
            ->assertSee($guidanceMarker)
            ->assertSee($perTrainingMarker);

        $this->withSession(['registration_confirmed_'.$reference => true])
            ->get(route('trainings.registration-confirmation', ['reference' => $reference]))
            ->assertOk()
            ->assertSee($guidanceMarker);
    }

    public function test_empty_or_whitespace_settings_omit_containers_cleanly(): void
    {
        $staff = $this->staff(StaffRole::SuperAdministrator);
        $this->actingAs($staff);

        Livewire::test(ManageSettings::class)
            ->fillForm([
                'company_name' => 'Stage 2B Empty Settings Co',
                'company_email' => 'empty2b@example.test',
                'registration_instructions' => '   ',
                'contact_info' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        [$training, $session] = $this->createPublicCourseAndSession();
        [, $reference] = $this->createConfirmationFixture($session);

        auth()->logout();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-test="home-contact-assistance"', false);

        $this->get(route('registration.status'))
            ->assertOk()
            ->assertDontSee('data-test="status-contact-assistance"', false);

        $this->get(route('trainings.register', ['slug' => $training->slug, 'session' => $session->id]))
            ->assertOk()
            ->assertDontSee('data-test="site-registration-guidance"', false);

        $this->withSession(['registration_confirmed_'.$reference => true])
            ->get(route('trainings.registration-confirmation', ['reference' => $reference]))
            ->assertOk()
            ->assertDontSee('data-test="confirmation-registration-guidance"', false);
    }

    public function test_html_and_script_payloads_in_settings_are_escaped_on_all_destinations(): void
    {
        $xssPayload = '<script>window.__xss=1</script><img src=x onerror=alert(1)>';
        SiteSetting::set('company.registration_instructions', $xssPayload);
        SiteSetting::set('company.contact_info', $xssPayload);

        [$training, $session] = $this->createPublicCourseAndSession();
        [, $reference] = $this->createConfirmationFixture($session);

        foreach ([
            $this->get('/'),
            $this->get(route('registration.status')),
            $this->get(route('trainings.register', ['slug' => $training->slug, 'session' => $session->id])),
            $this->withSession(['registration_confirmed_'.$reference => true])
                ->get(route('trainings.registration-confirmation', ['reference' => $reference])),
        ] as $response) {
            $response->assertOk();
            $response->assertDontSee('<script>window.__xss=1</script>', false);
            $response->assertDontSee('<img src=x onerror=alert(1)>', false);
            $response->assertSee('&lt;script&gt;window.__xss=1&lt;/script&gt;', false);
        }
    }

    public function test_long_guidance_text_and_corporate_wizard_state_render_without_collision(): void
    {
        $longText = str_repeat('Stage2B_UnbrokenToken ', 20).str_repeat('X', 80);
        SiteSetting::set('company.registration_instructions', $longText);
        SiteSetting::set('company.contact_info', $longText);

        [$training, $session] = $this->createPublicCourseAndSession();

        $this->get(route('trainings.register', ['slug' => $training->slug, 'session' => $session->id]))
            ->assertOk()
            ->assertSee('break-words', false);

        Livewire::test(PublicTrainingRegistration::class, ['training' => $training, 'session' => $session])
            ->assertSee($longText)
            ->call('nextStep')
            ->set('participants.0.full_name', 'Fictional Company Rep')
            ->set('participants.0.email', 'corp-rep-'.Str::uuid().'@example.test')
            ->set('participants.0.phone', '012-3334444')
            ->call('nextStep')
            ->set('sponsorship', 'company')
            ->set('company.name', 'Fictional Corporate Sponsor Sdn Bhd')
            ->assertSet('sponsorship', 'company')
            ->assertSet('company.name', 'Fictional Corporate Sponsor Sdn Bhd');
    }
}
