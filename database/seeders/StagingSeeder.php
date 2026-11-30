<?php

namespace Database\Seeders;

use App\Enums\SessionStatus;
use App\Enums\TrainingStatus;
use App\Models\Instructor;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StagingSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['staging', 'local', 'testing'])) {
            throw new \LogicException('StagingSeeder can only run in staging, local, or testing environments.');
        }

        $this->call(RolePermissionSeeder::class);

        DB::transaction(function (): void {
            // 1. Create Staging Staff Accounts
            $password = Hash::make('StagingPass2026!@#');

            $staffRoles = [
                'staging.superadmin@example.test' => ['Staging Super Administrator', 'super_administrator'],
                'staging.trainingadmin@example.test' => ['Staging Training Administrator', 'training_administrator'],
                'staging.regstaff@example.test' => ['Staging Registration Staff', 'registration_staff'],
                'staging.financestaff@example.test' => ['Staging Finance Staff', 'finance_staff'],
                'staging.participant@example.test' => ['Staging Participant', 'participant'],
            ];

            foreach ($staffRoles as $email => [$name, $role]) {
                $user = User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $name,
                        'password' => $password,
                        'is_active' => true,
                    ]
                );
                $user->forceFill(['email_verified_at' => now()])->save();
                $user->syncRoles([$role]);
            }

            // 2. Synthetic Categories
            $safetyCategory = TrainingCategory::firstOrCreate(
                ['slug' => 'workplace-safety'],
                ['name' => 'Workplace Safety & Health', 'description' => 'Comprehensive occupational safety and risk assessment.']
            );

            $firstAidCategory = TrainingCategory::firstOrCreate(
                ['slug' => 'first-aid-response'],
                ['name' => 'First Aid & Emergency Response', 'description' => 'Emergency medical preparedness and team life support.']
            );

            // 3. Synthetic Venue
            $venue = Venue::firstOrCreate(
                ['name' => 'Staging Corporate Training Hub (Petaling Jaya)'],
                [
                    'address' => 'Level 8, Menara Staging, Persiaran Barat',
                    'city' => 'Petaling Jaya',
                    'state' => 'Selangor',
                    'capacity' => 30,
                    'is_active' => true,
                ]
            );

            // 4. Synthetic Instructor
            $instructor = Instructor::firstOrCreate(
                ['email' => 'trainer.staging@example.test'],
                [
                    'name' => 'Ir. Ahmad Zulkifli (Staging Accredited)',
                    'professional_title' => 'Senior Safety Specialist & DOSH Certified Trainer',
                    'specialization' => 'Occupational Health & Fire Hazard Governance',
                    'phone' => '+60 3-7900 1122',
                    'is_active' => true,
                    'biography' => 'Over 15 years experience in industrial safety governance and hazard management.',
                ]
            );

            // 5. Synthetic Course 1: Fire Safety
            $fireSafety = Training::firstOrCreate(
                ['slug' => 'fire-safety-and-hazard-management-staging'],
                [
                    'public_id' => Str::uuid()->toString(),
                    'title' => 'Fire Safety & Hazard Management (Staging)',
                    'training_category_id' => $safetyCategory->id,
                    'status' => TrainingStatus::Published,
                    'published_at' => now()->subDays(5),
                    'fee_cents' => 45000,
                    'duration_minutes' => 960,
                    'delivery_type' => 'physical',
                    'default_capacity' => 25,
                    'short_description' => 'Comprehensive fire prevention, safety audit standards, and emergency evacuation management.',
                    'description' => 'Master occupational fire safety, compliance with Fire Services Act 1988, extinguisher selection, and coordinated evacuation management.',
                    'objectives' => 'Understand fire science, conduct risk assessments, and establish effective emergency response procedures.',
                    'target_participants' => 'Safety committee members, plant supervisors, and emergency response teams.',
                    'min_attendance_percentage' => 80.00,
                    'certificate_validity_months' => 24,
                    'signatory_name' => 'Dato\' Dr. Rahman Ismail',
                    'signatory_title' => 'Director of Academic Accreditation',
                ]
            );

            TrainingSession::firstOrCreate(
                [
                    'training_id' => $fireSafety->id,
                    'starts_at' => now()->addDays(14)->setTime(9, 0),
                ],
                [
                    'ends_at' => now()->addDays(15)->setTime(17, 0),
                    'venue_id' => $venue->id,
                    'instructor_id' => $instructor->id,
                    'capacity' => 25,
                    'status' => SessionStatus::Open,
                    'registration_deadline' => now()->addDays(10)->setTime(23, 59),
                ]
            );

            // 6. Synthetic Course 2: First Aid
            $firstAid = Training::firstOrCreate(
                ['slug' => 'first-aid-and-cpr-certification-staging'],
                [
                    'public_id' => Str::uuid()->toString(),
                    'title' => 'Occupational First Aid & CPR (Staging)',
                    'training_category_id' => $firstAidCategory->id,
                    'status' => TrainingStatus::Published,
                    'published_at' => now()->subDays(3),
                    'fee_cents' => 35000,
                    'duration_minutes' => 480,
                    'delivery_type' => 'physical',
                    'default_capacity' => 20,
                    'short_description' => 'Practical lifesaving techniques, CPR instruction, and trauma response.',
                    'description' => 'Comprehensive hands-on training covering adult CPR, Automated External Defibrillator (AED) usage, bandaging, and shock management.',
                    'objectives' => 'Administer timely CPR, recognize life-threatening emergencies, and stabilize trauma patients.',
                    'target_participants' => 'Designated workplace first aiders and operations staff.',
                    'min_attendance_percentage' => 100.00,
                    'certificate_validity_months' => 36,
                    'signatory_name' => 'Dato\' Dr. Rahman Ismail',
                    'signatory_title' => 'Director of Academic Accreditation',
                ]
            );

            TrainingSession::firstOrCreate(
                [
                    'training_id' => $firstAid->id,
                    'starts_at' => now()->addDays(21)->setTime(9, 0),
                ],
                [
                    'ends_at' => now()->addDays(21)->setTime(17, 0),
                    'venue_id' => $venue->id,
                    'instructor_id' => $instructor->id,
                    'capacity' => 20,
                    'status' => SessionStatus::Open,
                    'registration_deadline' => now()->addDays(18)->setTime(23, 59),
                ]
            );
        });
    }
}
