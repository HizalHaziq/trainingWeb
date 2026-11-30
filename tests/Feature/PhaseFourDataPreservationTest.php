<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourDataPreservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_baseline_fixtures_and_data_are_preserved(): void
    {
        // 1. Verify synthetic seeder behavior in test database
        $this->seed(DevelopmentSeeder::class);
        $reg = Registration::where('reference', 'REG-LOCAL-FIXTURE-001')->first();
        $this->assertNotNull($reg, 'Registration fixture REG-LOCAL-FIXTURE-001 must exist.');
        $this->assertSame(45000, $reg->total_cents);
        $this->assertSame(1, $reg->seat_count);

        $pay = Payment::where('reference', 'PAY-LOCAL-FIXTURE-001')->first();
        $this->assertNotNull($pay, 'Payment fixture PAY-LOCAL-FIXTURE-001 must exist.');
        $this->assertSame(45000, $pay->amount_cents);

        $company = Company::where('registration_number', 'SYNTHETIC-001')->first();
        $this->assertNotNull($company);
        $this->assertSame('Example Manufacturing (Fictional)', $company->name);

        $participant = Participant::where('email', 'participant@example.test')->first();
        $this->assertNotNull($participant);

        $pivot = RegistrationParticipant::where('registration_id', $reg->id)->first();
        $this->assertNotNull($pivot);
        $this->assertSame($participant->id, $pivot->participant_id);

        // 2. Verify pre-migration backup file exists and has content
        $backupPath = base_path('database/backups/company_training_phase3_backup.sql');
        $this->assertFileExists($backupPath);
        $this->assertGreaterThan(10000, filesize($backupPath));

        $backupContents = file_get_contents($backupPath);
        $this->assertStringContainsString('REG-LOCAL-FIXTURE-001', $backupContents);
        $this->assertStringContainsString('PAY-LOCAL-FIXTURE-001', $backupContents);
        $this->assertStringContainsString('SYNTHETIC-001', $backupContents);
    }
}
