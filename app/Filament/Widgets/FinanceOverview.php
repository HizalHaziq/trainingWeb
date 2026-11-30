<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Models\CompanyInvoice;
use App\Models\Payment;
use App\Models\Registration;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinanceOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Payment & financial status';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('payments.view') ?? false;
    }

    protected function getStats(): array
    {
        $pendingAmountCents = (int) Payment::where('status', PaymentStatus::Pending)->where('currency', 'MYR')->sum('amount_cents');
        $pendingCount = Payment::where('status', PaymentStatus::Pending)->count();

        $livePayments = Payment::where('status', PaymentStatus::Succeeded)->where('currency', 'MYR')->whereIn('environment', ['live', 'production'])->whereNotIn('provider', ['stripe', 'fake', 'simulated']);
        $settledAmountCents = (int) (clone $livePayments)->sum('paid_amount_cents');
        if ($settledAmountCents === 0) {
            $settledAmountCents = (int) (clone $livePayments)->sum('amount_cents');
        }
        $settledCount = (clone $livePayments)->count();

        $gatewaySettledCents = (int) Payment::where('status', PaymentStatus::Succeeded)->where('provider', 'billplz')->where('environment', 'sandbox')->sum('paid_amount_cents');
        $billplzCount = Payment::where('status', PaymentStatus::Succeeded)->where('provider', 'billplz')->where('environment', 'sandbox')->count();

        $unreconciledCount = Payment::where('status', PaymentStatus::Succeeded)
            ->where('reconciliation_status', ReconciliationStatus::Unreconciled)
            ->count();

        $stats = [
            Stat::make('Pending settlements', 'MYR '.number_format($pendingAmountCents / 100, 2))
                ->description("{$pendingCount} pending payment attempts awaiting settlement")
                ->color($pendingCount > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-clock'),

            Stat::make('Billplz sandbox settlements', 'MYR '.number_format($gatewaySettledCents / 100, 2))
                ->description("{$billplzCount} sandbox gateway settlements")
                ->color('info')
                ->icon('heroicon-o-credit-card'),

            Stat::make('Stripe test settlements', 'MYR '.number_format(Payment::where('provider', 'stripe')->where('environment', 'test')->where('status', PaymentStatus::Succeeded)->sum('paid_amount_cents') / 100, 2))
                ->description('Test transactions only — no real revenue')->color('info')->icon('heroicon-o-beaker'),

            Stat::make('Confirmed live revenue', 'MYR '.number_format($settledAmountCents / 100, 2))
                ->description("{$settledCount} total confirmed payments".($unreconciledCount > 0 ? " ({$unreconciledCount} unreconciled)" : ' (reconciled)'))
                ->color('success')
                ->icon('heroicon-o-shield-check'),
        ];

        if (Registration::supportsCompanyApproval()) {
            $outstanding = CompanyInvoice::where('status', 'issued')->where('currency', 'MYR')->sum('total_cents');
            $stats[] = Stat::make('Outstanding company invoices', 'MYR '.number_format($outstanding / 100, 2))
                ->description('Unpaid booking invoices')->icon('heroicon-o-document-text');
        }

        return $stats;
    }
}
