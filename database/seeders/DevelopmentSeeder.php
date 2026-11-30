<?php

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Models\Company;
use App\Models\Instructor;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\SiteSetting;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Synthetic fixtures can only be seeded in local/testing environments.');
        }

        $this->call(RolePermissionSeeder::class);

        DB::transaction(function (): void {
            $category = TrainingCategory::updateOrCreate(['slug' => 'workplace-safety'], [
                'name' => 'Workplace Safety', 'description' => 'Fictional local development programmes.',
            ]);
            $venue = Venue::firstOrCreate(['name' => 'Example Learning Centre (Fictional)'], [
                'city' => 'Shah Alam', 'state' => 'Selangor', 'capacity' => 24,
                'address' => 'Fictional development venue; no public address.',
            ]);
            $instructor = Instructor::firstOrCreate(['email' => 'instructor@example.test'], [
                'name' => 'Example Instructor', 'biography' => 'Synthetic instructor profile.',
            ]);

            foreach ([
                ['working-at-height', 'Working at Height Safety', 480, 45000, 'published'],
                ['workplace-first-aid', 'Workplace First Aid', 960, 68000, 'published'],
                ['risk-assessment', 'Practical Risk Assessment', 480, 38000, 'draft'],
            ] as $index => [$slug, $title, $duration, $fee, $status]) {
                $training = Training::updateOrCreate(['slug' => $slug], [
                    'training_category_id' => $category->id, 'title' => $title,
                    'short_description' => 'Synthetic training record for local foundation verification.',
                    'description' => '<p>Fictional programme. This is development data.</p>',
                    'duration_minutes' => $duration, 'fee_cents' => $fee,
                    'default_capacity' => 24, 'status' => $status,
                    'published_at' => $status === 'published' ? now() : null,
                ]);
                $start = now('Asia/Kuala_Lumpur')->addDays(14 + $index * 7)->setTime(9, 0)->utc();
                TrainingSession::firstOrCreate(['training_id' => $training->id], [
                    'venue_id' => $venue->id, 'instructor_id' => $instructor->id,
                    'starts_at' => $start, 'ends_at' => $start->copy()->addHours(8),
                    'registration_deadline' => $start->copy()->subDays(2),
                    'capacity' => 24, 'status' => 'scheduled',
                ]);
            }

            $company = Company::firstOrCreate(['registration_number' => 'SYNTHETIC-001'], [
                'name' => 'Example Manufacturing (Fictional)', 'billing_email' => 'billing@example.test',
            ]);
            $user = User::firstOrCreate(['email' => 'participant@example.test'], [
                'name' => 'Example Participant', 'password' => Str::random(48),
            ]);
            $user->assignRole(StaffRole::Participant);
            $participant = Participant::firstOrCreate(['user_id' => $user->id], [
                'company_id' => $company->id, 'full_name' => 'Example Participant',
                'email' => 'participant@example.test', 'job_title' => 'Synthetic role',
            ]);
            $registration = Registration::firstOrCreate(['reference' => 'REG-LOCAL-FIXTURE-001'], [
                'user_id' => $user->id, 'training_session_id' => TrainingSession::firstOrFail()->id,
                'company_id' => $company->id, 'sponsorship' => 'company', 'total_cents' => 45000,
                'terms_version' => 'development-fixture', 'terms_accepted_at' => now(), 'submitted_at' => now(),
            ]);
            RegistrationParticipant::firstOrCreate(['registration_id' => $registration->id, 'participant_id' => $participant->id], ['fee_cents' => 45000]);
            Payment::firstOrCreate(['reference' => 'PAY-LOCAL-FIXTURE-001'], [
                'registration_id' => $registration->id, 'amount_cents' => 45000,
                'provider' => 'simulated', 'status' => 'pending',
            ]);
            SiteSetting::firstOrCreate(['key' => 'company.name'], ['value' => 'Company Training (Fictional)', 'group' => 'company']);
        });
    }
}
