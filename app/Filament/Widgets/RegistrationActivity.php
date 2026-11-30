<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\View\View;

class RegistrationActivity extends ChartWidget
{
    protected static ?int $sort = 6;

    protected ?string $heading = 'Registration status';

    protected ?string $description = 'Current application counts by status';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('registrations.view') ?? false;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getMaxHeight(): ?string
    {
        return '30rem';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                font: { size: 18 },
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { precision: 0 } },
                    y: { ticks: { autoSkip: false } }
                },
                onResize(chart) {
                    chart.options.font.size = parseFloat(getComputedStyle(document.documentElement).fontSize);
                }
            }
            JS);
    }

    public function getChartAssistiveContent(): View
    {
        return view('filament.widgets.registration-chart-summary', ['data' => $this->getCachedData()]);
    }

    protected function getData(): array
    {
        $counts = Registration::query()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $statuses = RegistrationStatus::cases();

        return [
            'datasets' => [[
                'label' => 'Registrations',
                'data' => array_map(fn ($status) => (int) ($counts[$status->value] ?? 0), $statuses),
            ]],
            'labels' => array_map(fn ($status) => str($status->value)->replace('_', ' ')->title()->toString(), $statuses),
        ];
    }
}
