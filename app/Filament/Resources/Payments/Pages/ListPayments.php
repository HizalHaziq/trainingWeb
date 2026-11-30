<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Widgets\FinanceOverview;
use App\Models\Payment;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderWidgets(): array
    {
        return [FinanceOverview::class];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Payments')
                ->badge(fn (): int => Payment::count()),
            'needs_review' => Tab::make('Needs Review')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->needsFinanceReview())
                ->badge(fn (): int => Payment::needsFinanceReview()->count())
                ->badgeColor('danger'),
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PaymentStatus::Pending))
                ->badge(fn (): int => Payment::where('status', PaymentStatus::Pending)->count())
                ->badgeColor('warning'),
            'succeeded' => Tab::make('Paid / Succeeded')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PaymentStatus::Succeeded))
                ->badgeColor('success'),
            'refunded' => Tab::make('Refunded')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PaymentStatus::Refunded)),
        ];
    }
}
