<?php

namespace Database\Seeders;

use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\CertificateEligibilityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PhaseThirteenDemoSeeder extends Seeder
{
    public function run(): void
    {
        $connection = config('database.default');
        if (! app()->environment('staging') || config("database.connections.$connection.database") !== 'company_training_staging'
            || ! in_array(config('mail.default'), ['log', 'array'], true) || config('payment.live_enabled')) {
            throw new \LogicException('Phase 13 fixtures require the isolated staging database, safe mail, and disabled live payments.');
        }

        if (Training::withTrashed()->where('slug', 'phase13-supervisor-demonstration')->exists()) {
            $this->command?->info('Existing Phase 13 fixtures retained without changes.');

            return;
        }

        $actor = User::where('email', 'staging.superadmin@example.test')->firstOrFail();
        if (! $actor->can('certificates.manage')) {
            throw new \LogicException('Use an existing authorized staging administrator.');
        }

        DB::transaction(function () use ($actor): void {
            $category = TrainingCategory::create(['name' => 'Supervisor demonstration (fictional)', 'slug' => 'phase13-supervisor-demo', 'is_active' => true]);
            $venue = Venue::create(['name' => 'Phase 13 Fictional Learning Room', 'city' => 'Shah Alam', 'capacity' => 20, 'is_active' => true,
                'address' => 'Demonstration venue only; no actual event takes place here.']);
            $training = Training::create(['training_category_id' => $category->id, 'title' => 'Supervisor Demonstration — Fictional Workplace Learning',
                'slug' => 'phase13-supervisor-demonstration', 'short_description' => 'Fictional acceptance fixtures. No actual training or accreditation is offered.',
                'description' => '<p>For company acceptance review only. All people, organizations and schedules are fictional.</p>',
                'duration_minutes' => 480, 'fee_cents' => 45000, 'currency' => 'MYR', 'default_capacity' => 20,
                'status' => 'published', 'published_at' => now(), 'is_demo' => true, 'has_assessment' => false]);
            $start = now()->addDays(14)->setTime(1, 0);
            $session = TrainingSession::create(['training_id' => $training->id, 'venue_id' => $venue->id, 'capacity' => 20,
                'starts_at' => $start, 'ends_at' => $start->copy()->addHours(8), 'registration_deadline' => $start->copy()->subDays(2), 'status' => 'scheduled']);
            $corporateRegistration = BookingService::book(['session_id' => $session->id, 'sponsorship' => 'company', 'terms_accepted' => true,
                'idempotency_key' => (string) Str::uuid(), 'company' => ['name' => 'Phase 13 Fictional Engineering',
                    'registration_number' => 'FICTIONAL-PHASE13', 'billing_email' => 'phase13-billing@example.test',
                    'contact_person' => 'Fictional Coordinator', 'phone' => '+60123456789'],
                'participants' => [['full_name' => 'Fictional Company Learner', 'email' => 'phase13-company@example.test', 'phone' => '+60123456789']]]);
            if ($corporateRegistration->training_session_id !== $session->id) {
                throw new \LogicException('Fixture booking must belong to the newly created demonstration session.');
            }
            $practice = TrainingSession::create(['training_id' => $training->id, 'venue_id' => $venue->id, 'capacity' => 20,
                'starts_at' => $start->copy()->addDay(), 'ends_at' => $start->copy()->addDay()->addHours(8),
                'registration_deadline' => $start->copy()->subDays(2), 'fee_cents' => 0, 'status' => 'scheduled']);
            $registration = BookingService::book(['session_id' => $practice->id, 'sponsorship' => 'self', 'terms_accepted' => true,
                'idempotency_key' => (string) Str::uuid(),
                'participants' => [['full_name' => 'Fictional Certificate Learner', 'email' => 'phase13-certificate@example.test', 'phone' => '+60123456789']]]);
            if ($registration->training_session_id !== $practice->id) {
                throw new \LogicException('Fixture booking must belong to the newly created practice session.');
            }
            // Only this newly created practice session is moved into the past.
            $practice->update(['registration_deadline' => now()->subDays(4), 'starts_at' => now()->subDays(3),
                'ends_at' => now()->subDays(2), 'status' => 'completed']);
            $attendee = $registration->registrationParticipants()->firstOrFail();
            CertificateEligibilityService::approveCompletion($attendee, $actor, 'Fictional Phase 13 demonstration completion.');
            CertificateEligibilityService::issueCertificate($attendee->fresh(), $actor);
        });
        $this->command?->info('Added fictional corporate approval, completion and certificate examples. No payment was charged.');
    }
}
