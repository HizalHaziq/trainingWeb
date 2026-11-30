<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Enums\CompanyVerificationStatus;
use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCompanies extends ListRecords
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add Company'),
        ];
    }

    public function getTabs(): array
    {
        if (! Company::supportsExtendedVerificationSchema()) {
            return [];
        }

        return [
            'all' => Tab::make('All Companies')
                ->badge(fn (): int => Company::count()),
            'pending_verification' => Tab::make('Pending Verification')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('verification_status', CompanyVerificationStatus::PendingVerification))
                ->badge(fn (): int => Company::where('verification_status', CompanyVerificationStatus::PendingVerification)->count())
                ->badgeColor('warning'),
            'verified' => Tab::make('Verified Directory')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('verification_status', CompanyVerificationStatus::Verified))
                ->badge(fn (): int => Company::where('verification_status', CompanyVerificationStatus::Verified)->count())
                ->badgeColor('success'),
            'needs_attention' => Tab::make('Needs Correction / Duplicate')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where(
                    fn (Builder $q): Builder => $q
                        ->whereIn('verification_status', [CompanyVerificationStatus::NeedsCorrection, CompanyVerificationStatus::Rejected])
                        ->orWhere('duplicate_review_flag', true)
                ))
                ->badge(fn (): int => Company::where(
                    fn (Builder $q): Builder => $q
                        ->whereIn('verification_status', [CompanyVerificationStatus::NeedsCorrection, CompanyVerificationStatus::Rejected])
                        ->orWhere('duplicate_review_flag', true)
                )->count())
                ->badgeColor('danger'),
        ];
    }
}
