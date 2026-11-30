<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\NotificationOutbox;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationStatusHistory;
use App\Models\SeatReservation;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PostAuditAdministrativeConcurrencyTest extends TestCase
{
    use DatabaseTransactions;

    #[TestWith(['approve', 'reject'])]
    #[TestWith(['approve', 'cancel'])]
    #[TestWith(['approve', 'approve'])]
    #[TestWith(['reject', 'reject'])]
    public function test_mysql_serializes_concurrent_admin_decisions_using_the_state_each_actor_reviewed(string $first, string $second): void
    {
        $staff = $this->staff();
        $owner = User::factory()->create(['email' => 'stage1-'.Str::uuid().'@example.test']);
        $training = Training::factory()->create();
        $session = TrainingSession::factory()->for($training)->create(['status' => 'open', 'capacity' => 1]);
        $company = Company::factory()->create();
        $registration = Registration::factory()->for($session, 'session')->for($owner, 'user')->for($company, 'company')->create(['status' => 'awaiting_approval', 'sponsorship' => 'company', 'seat_count' => 1, 'total_cents' => 5000]);
        SeatReservation::create(['registration_id' => $registration->id, 'training_session_id' => $session->id, 'seat_count' => 1, 'status' => 'held']);
        $directory = storage_path('framework/testing/stage1-'.Str::uuid());
        mkdir($directory, 0700, true);
        $script = <<<'WORKER'
<?php
require getenv('STAGE1_ROOT').'/vendor/autoload.php';
$app = require getenv('STAGE1_ROOT').'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! app()->environment('testing') || config('database.connections.mysql.database') !== 'company_training_testing') { exit(2); }
Illuminate\Support\Facades\Http::preventStrayRequests();
Illuminate\Support\Facades\Mail::fake();
$registration = App\Models\Registration::findOrFail((int) $argv[1]);
$actor = App\Models\User::findOrFail((int) $argv[2]);
file_put_contents($argv[4].'/ready-'.$argv[5], 'ready');
$deadline = microtime(true) + 10;
while (! is_file($argv[4].'/go')) { if (microtime(true) > $deadline) { exit(3); } usleep(1000); }
try { App\Services\BookingService::{$argv[3]}($registration, $actor, 'Concurrent fictional decision'); echo 'APPLIED'; }
catch (App\Exceptions\BookingException $exception) { echo 'REJECTED_STALE'; }
WORKER;
        file_put_contents($directory.'/worker.php', $script);
        $connection = config('database.connections.mysql');
        $environment = ['APP_ENV' => 'testing', 'STAGE1_ROOT' => base_path(), 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'company_training_testing', 'DB_HOST' => $connection['host'], 'DB_PORT' => (string) $connection['port'], 'DB_USERNAME' => $connection['username'], 'DB_PASSWORD' => $connection['password'], 'MAIL_MAILER' => 'array', 'LARAVEL_STORAGE_PATH' => storage_path()];
        $processes = [];
        DB::commit();
        try {
            foreach ([$first, $second] as $index => $action) {
                $process = new Process([PHP_BINARY, $directory.'/worker.php', (string) $registration->id, (string) $staff->id, $action, $directory, (string) $index], base_path(), $environment);
                $process->setTimeout(15);
                $process->start();
                $processes[] = $process;
            }
            $deadline = microtime(true) + 10;
            while (! is_file($directory.'/ready-0') || ! is_file($directory.'/ready-1')) {
                if (microtime(true) > $deadline) {
                    $this->fail('Concurrent worker did not reach the reviewed-state barrier.');
                }
                usleep(1000);
            }
            file_put_contents($directory.'/go', 'go');
            foreach ($processes as $process) {
                $process->wait();
                $this->assertSame(0, $process->getExitCode());
            }
            $results = array_map(fn (Process $process): string => trim($process->getOutput()), $processes);
            sort($results);
            $this->assertSame(['APPLIED', 'REJECTED_STALE'], $results);
            $this->assertSame(1, RegistrationStatusHistory::where('registration_id', $registration->id)->count());
            $this->assertContains($registration->fresh()->status->value, ['awaiting_payment', 'rejected', 'cancelled']);
            $this->assertGreaterThanOrEqual(0, $session->fresh()->availableSeats());
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop();
                }
            }
            Payment::where('registration_id', $registration->id)->delete();
            SeatReservation::where('registration_id', $registration->id)->delete();
            RegistrationStatusHistory::where('registration_id', $registration->id)->delete();
            AuditLog::where('subject_type', Registration::class)->where('subject_id', $registration->id)->delete();
            NotificationOutbox::where('recipient_email', $owner->email)->delete();
            $registration->delete();
            $category = $training->category;
            $venue = $session->venue;
            $session->forceDelete();
            $training->forceDelete();
            $venue?->forceDelete();
            $category?->forceDelete();
            $owner->delete();
            $staff->delete();
            $company->delete();
            foreach (glob($directory.'/*') as $file) {
                unlink($file);
            }
            rmdir($directory);
            DB::beginTransaction();
        }
    }
}
