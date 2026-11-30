<?php

namespace App\Console\Commands;

use App\Models\MediaCleanupCandidate;
use App\Support\MediaCleanup;
use Illuminate\Console\Command;

class CleanupMedia extends Command
{
    protected $signature = 'media:cleanup {--scan-orphans : Include unreferenced managed files older than 24 hours}';

    protected $description = 'Retry safe media cleanup after checking every reference';

    public function handle(MediaCleanup $cleanup): int
    {
        if ($this->option('scan-orphans')) {
            $cleanup->scanOrphans();
        }
        MediaCleanupCandidate::query()->eachById(fn ($candidate) => $cleanup->process($candidate->id));
        $pending = MediaCleanupCandidate::count();
        $this->info('Cleanup finished. Pending retries: '.$pending);

        return $pending === 0 ? self::SUCCESS : self::FAILURE;
    }
}
