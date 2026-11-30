<?php

namespace Database\Factories;

use App\Enums\CompanyVerificationStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Company> */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company().' Sdn Bhd',
            'registration_number' => fake()->unique()->numerify('202401######'),
            'verification_status' => CompanyVerificationStatus::Verified,
            'submission_source' => 'staff',
            'billing_email' => fake()->companyEmail(),
            'contact_person' => fake()->name(),
            'billing_address' => fake()->address(),
            'phone' => '+603-'.fake()->numerify('#### ####'),
            'verified_at' => now(),
        ];
    }

    public function pendingVerification(): static
    {
        return $this->state(fn (): array => [
            'verification_status' => CompanyVerificationStatus::PendingVerification,
            'submission_source' => 'public_registration',
            'verified_at' => null,
            'verified_by' => null,
        ]);
    }

    public function verified(): static
    {
        return $this->state(fn (): array => [
            'verification_status' => CompanyVerificationStatus::Verified,
            'verified_at' => now(),
        ]);
    }

    public function needsCorrection(?string $notes = 'Please confirm your 12-digit SSM registration number.'): static
    {
        return $this->state(fn (): array => [
            'verification_status' => CompanyVerificationStatus::NeedsCorrection,
            'correction_notes' => $notes,
        ]);
    }

    public function rejected(?string $reason = 'Organization could not be verified.'): static
    {
        return $this->state(fn (): array => [
            'verification_status' => CompanyVerificationStatus::Rejected,
            'rejection_reason' => $reason,
            'verified_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'verification_status' => CompanyVerificationStatus::Inactive,
        ]);
    }
}
