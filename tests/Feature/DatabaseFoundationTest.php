<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_test_bootstrap_rejects_a_connection_url_that_selects_a_protected_database(): void
    {
        $bootstrap = <<<'PHP'
require 'vendor/autoload.php';
$test = new class('probe') extends Tests\TestCase {};
try {
    $test->createApplication();
} catch (RuntimeException $exception) {
    echo $exception->getMessage();
    exit(1);
}
PHP;
        $process = new Process([PHP_BINARY, '-r', $bootstrap], base_path(), [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => 'company_training_testing',
            'DB_URL' => 'mysql://localhost/company_training',
        ]);

        $process->run();

        $this->assertSame(1, $process->getExitCode());
        $this->assertSame('Tests require a dedicated MySQL database ending in _testing.', $process->getOutput());
    }

    public function test_all_core_tables_exist_on_actual_mysql_8(): void
    {
        $version = DB::selectOne('SELECT VERSION() AS version')->version;
        $this->assertMatchesRegularExpression('/^8\./', $version);
        $this->assertStringNotContainsString('MariaDB', $version);

        foreach (['users', 'roles', 'permissions', 'companies', 'participants', 'training_categories', 'trainings', 'training_images', 'training_sessions', 'venues', 'instructors', 'banners', 'registrations', 'registration_participants', 'payments', 'payment_transactions', 'refunds', 'receipts', 'attendance_records', 'certificates', 'notifications', 'site_settings', 'audit_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: $table");
        }
    }

    public function test_a_programme_has_multiple_sessions_and_integer_myr_fees(): void
    {
        $training = Training::factory()->has(TrainingSession::factory()->count(3), 'sessions')->create(['fee_cents' => 45678]);
        $this->assertCount(3, $training->sessions);
        $this->assertSame(45678, $training->fee_cents);
        $this->assertSame('MYR', $training->fresh()->currency);
        $this->assertSame($training->id, $training->sessions->first()->training->id);
        $this->assertNotEmpty($training->public_id);
    }

    public static function invalidSessions(): array
    {
        return [
            'zero capacity' => [['capacity' => 0]],
            'end before start' => [['starts_at' => '2026-11-16 09:00:00', 'ends_at' => '2026-11-16 08:00:00', 'registration_deadline' => '2026-11-14 00:00:00']],
            'deadline after start' => [['registration_deadline' => '2099-01-01 00:00:00']],
        ];
    }

    #[DataProvider('invalidSessions')]
    public function test_mysql_rejects_invalid_session_constraints(array $attributes): void
    {
        $this->expectException(QueryException::class);
        TrainingSession::factory()->create($attributes);
    }

    public function test_mysql_rejects_duplicate_training_slugs(): void
    {
        Training::factory()->create(['slug' => 'unique-programme']);
        $this->expectException(QueryException::class);
        Training::factory()->create(['slug' => 'unique-programme']);
    }

    public function test_mysql_rejects_a_discount_above_the_base_fee(): void
    {
        $this->expectException(QueryException::class);
        Training::factory()->create(['fee_cents' => 10000, 'promotional_fee_cents' => 12000]);
    }

    public function test_mysql_rejects_orphan_sessions(): void
    {
        $this->expectException(QueryException::class);
        TrainingSession::factory()->create(['training_id' => 999999]);
    }

    public function test_registration_and_payment_defaults_never_imply_confirmation(): void
    {
        $registration = Registration::factory()->create()->fresh();
        $payment = Payment::factory()->for($registration)->create()->fresh();
        $this->assertSame(RegistrationStatus::Pending, $registration->status);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertNull($payment->paid_at);
        $this->assertStringStartsWith('REG-', $registration->reference);
        $this->assertStringStartsWith('PAY-', $payment->reference);
        $this->assertNotEmpty($payment->idempotency_key);
        $this->assertSame($registration->id, $payment->registration->id);
    }

    public function test_mysql_rejects_duplicate_provider_events(): void
    {
        $attributes = [
            'payment_id' => Payment::factory()->create()->id, 'provider' => 'simulated',
            'provider_event_id' => 'synthetic-event-001', 'type' => 'payment.pending',
            'amount_cents' => 45000, 'payload_hash' => hash('sha256', 'fictional'),
        ];
        PaymentTransaction::create($attributes);
        $this->expectException(QueryException::class);
        PaymentTransaction::create($attributes);
    }

    public function test_online_join_details_are_encrypted_and_hidden(): void
    {
        $session = TrainingSession::factory()->create(['online_join_details' => 'Synthetic meeting password']);
        $stored = DB::table('training_sessions')->where('id', $session->id)->value('online_join_details');
        $this->assertNotSame('Synthetic meeting password', $stored);
        $this->assertSame('Synthetic meeting password', $session->fresh()->online_join_details);
        $this->assertArrayNotHasKey('online_join_details', $session->toArray());
    }

    public function test_synthetic_seeding_is_idempotent_and_creates_no_staff_passwords(): void
    {
        $this->seed(DevelopmentSeeder::class);
        $this->seed(DevelopmentSeeder::class);
        $this->assertDatabaseCount('trainings', 3);
        $this->assertDatabaseCount('training_sessions', 3);
        $this->assertDatabaseCount('registrations', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('participant@example.test', User::sole()->email);
        $this->assertSame(PaymentStatus::Pending, Payment::sole()->status);
    }

    public function test_audit_records_cannot_be_edited_via_the_model(): void
    {
        $log = AuditLog::create(['event' => 'synthetic.test']);
        $this->expectException(\LogicException::class);
        $log->update(['event' => 'tampered']);
    }
}
