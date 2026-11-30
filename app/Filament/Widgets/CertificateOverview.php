<?php

namespace App\Filament\Widgets;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingEvaluation;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CertificateOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Certification & completion statistics';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('certificates.view') ?? false;
    }

    protected function getStats(): array
    {
        $validCerts = Certificate::where('status', CertificateStatus::Valid)->count();
        $completionsCount = TrainingCompletionRecord::where('status', 'completed')->count();
        $evaluations = TrainingEvaluation::whereNotNull('submitted_at')->get();
        $evalCount = $evaluations->count();
        $avgScore = $evalCount > 0 ? round($evaluations->avg('overall_rating'), 1) : 5.0;
        $totalDownloads = Certificate::sum('download_count');

        return [
            Stat::make('Active Certificates', (string) $validCerts)
                ->description('Cryptographically verified credentials')
                ->color('success')
                ->icon('heroicon-o-academic-cap'),

            Stat::make('Course Completions', (string) $completionsCount)
                ->description('Qualified for certification')
                ->color('info')
                ->icon('heroicon-o-check-circle'),

            Stat::make('Evaluation Rating', "{$avgScore} / 5.0")
                ->description("{$evalCount} feedback submissions")
                ->color($avgScore >= 4.0 ? 'success' : 'warning')
                ->icon('heroicon-o-star'),

            Stat::make('Certificate Downloads', (string) $totalDownloads)
                ->description('Official PDF downloads')
                ->color('gray')
                ->icon('heroicon-o-arrow-down-tray'),
        ];
    }
}
