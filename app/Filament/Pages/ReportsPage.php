<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\RegistrationActivity;
use App\Services\ReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ReportsPage extends Page
{
    protected static ?string $title = 'Operational reports';

    protected static ?string $navigationLabel = 'Reports';

    protected static ?string $slug = 'reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Results & Finance';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.reports-page';

    public string $activeReport = 'registrations';

    public ?string $startDate = null;

    public ?string $endDate = null;

    public static function canAccess(): bool
    {
        return collect(ReportService::definitions())->contains(fn (array $report): bool => auth()->user()?->can($report['permission']) ?? false);
    }

    protected function getFooterWidgets(): array
    {
        return [RegistrationActivity::class];
    }

    public function mount(): void
    {
        $month = now(config('training.display_timezone'))->toImmutable();
        $this->startDate = $month->startOfMonth()->toDateString();
        $this->endDate = $month->endOfMonth()->toDateString();
        $this->activeReport = array_key_first($this->getAvailableReportsProperty());
        if (request()->filled('report')) {
            $report = request()->query('report');
            abort_unless(is_string($report), 422);
            $this->setReport($report);
        }
    }

    /** @return array<string, string> */
    public function getAvailableReportsProperty(): array
    {
        return collect(ReportService::definitions())->filter(fn (array $report): bool => auth()->user()?->can($report['permission']) ?? false)
            ->mapWithKeys(fn (array $report, string $key): array => [$key => $report['label']])->all();
    }

    public function setReport(string $report): void
    {
        Gate::authorize(ReportService::definitions()[$report]['permission'] ?? 'reports.invalid');
        $this->activeReport = $report;
    }

    public function exportCsv(): ?StreamedResponse
    {
        $this->validateDateRange();

        return ReportService::exportReportCsv($this->activeReport, auth()->user(), [
            'start_date' => $this->startDate, 'end_date' => $this->endDate,
        ]);
    }

    public function updatedStartDate(): void
    {
        $this->validateDateRange();
    }

    public function updatedEndDate(): void
    {
        $this->validateDateRange();
    }

    public function getReportDataProperty(): mixed
    {
        Gate::authorize(ReportService::definitions()[$this->activeReport]['permission'] ?? 'reports.invalid');
        if ($this->activeReport === 'registrations') {
            $validator = Validator::make(['startDate' => $this->startDate, 'endDate' => $this->endDate], $this->dateRules());
            if ($validator->fails()) {
                $this->setErrorBag($validator->errors());

                return ['records' => collect(), 'total_registrations' => 0, 'total_seats' => 0, 'total_cents' => 0];
            }
            $this->resetValidation(['startDate', 'endDate']);
        }

        return match ($this->activeReport) {
            'registrations' => ReportService::getRegistrationSummary($this->startDate, $this->endDate),
            'popularity' => ReportService::getProgrammePopularity(),
            'session_counts' => ReportService::getSessionRegistrationCounts(),
            'company_sponsorship' => ReportService::getCompanySponsorshipReport(),
            'cancellations_rejections' => ReportService::getCancellationsAndRejectionsReport(),
            'capacity' => ReportService::getCapacityUtilizationReport(),
            'pending_payments' => ReportService::getPendingPaymentSummary(),
            'completions' => ReportService::getTrainingCompletionSummary(),
        };
    }

    /** @return array<string, list<string>> */
    private function dateRules(): array
    {
        return [
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d', ...($this->startDate ? ['after_or_equal:startDate'] : [])],
        ];
    }

    private function validateDateRange(): void
    {
        if ($this->activeReport === 'registrations') {
            $this->validate($this->dateRules());
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')->label('Export report CSV')->color('primary')->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (): bool => auth()->user()->can('reports.export'))->action(fn () => $this->exportCsv()),
            Action::make('print_report')->label('Print report')->color('gray')->icon(Heroicon::OutlinedPrinter)
                ->extraAttributes(['onclick' => 'window.print()']),
        ];
    }
}
