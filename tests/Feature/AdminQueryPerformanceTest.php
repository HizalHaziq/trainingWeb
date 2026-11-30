<?php

namespace Tests\Feature;

use App\Models\Participant;
use App\Models\Registration;
use App\Models\TrainingSession;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminQueryPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public static function reports(): array
    {
        return [['getProgrammePopularity'], ['getSessionRegistrationCounts'], ['getCapacityUtilizationReport'], ['getTrainingCompletionSummary']];
    }

    #[DataProvider('reports')]
    public function test_report_relationship_queries_do_not_grow_per_programme_or_session(string $method): void
    {
        $completedSession = [
            'status' => 'completed',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
            'registration_deadline' => now()->subDays(3),
        ];
        $session = TrainingSession::factory()->create($completedSession);
        Registration::factory()->for($session, 'session')->create(['status' => 'confirmed']);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $small = ReportService::$method();
        $smallCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        TrainingSession::factory()->count(5)->create($completedSession);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $large = ReportService::$method();
        $largeCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertCount(1, $small);
        $this->assertCount(6, $large);
        $this->assertSame($smallCount, $largeCount, 'Adding programmes/sessions introduced per-row relationship queries.');
    }

    public function test_participant_duplicate_badges_do_not_add_per_row_queries(): void
    {
        Participant::factory()->count(6)->create(['email' => 'duplicate@example.test']);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $people = Participant::withDuplicateCounts()->get();
        foreach ($people as $person) {
            $duplicates = $person->findDuplicates();
            $this->assertSame(5, $duplicates['duplicate_email_count']);
            $this->assertTrue($duplicates['has_duplicates']);
        }
        $this->assertCount(1, DB::getQueryLog());
        DB::disableQueryLog();
    }
}
