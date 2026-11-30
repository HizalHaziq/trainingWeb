<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RetryFailedNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:retry {--limit=50 : Maximum number of failed notifications to retry} {--max-attempts=3 : Maximum attempt count threshold}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retry failed email notifications recorded in the notification outbox';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $limit = (int) $this->option('limit');
        $maxAttempts = (int) $this->option('max-attempts');

        $lock = Cache::lock('notifications:retry', 600);
        if (! $lock->get()) {
            $this->warn('Another notification retry run is already running; skipping to avoid duplicate messages.');

            return self::SUCCESS;
        }

        $this->info("Scanning for failed notifications (max attempts: {$maxAttempts}, limit: {$limit})...");

        try {
            $retried = NotificationService::retryFailedNotifications($maxAttempts, $limit);
        } finally {
            $lock->release();
        }

        $this->info("Successfully redelivered {$retried} notification(s).");

        return self::SUCCESS;
    }
}
