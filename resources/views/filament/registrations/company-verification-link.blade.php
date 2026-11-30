@php
    /** @var \App\Models\Registration $record */
    $record = $record ?? $getRecord();
    $user = auth()->user();
    $company = $record->company;
    $companyUrl = null;

    if ($company !== null) {
        if ($user?->can('update', $company) ?? false) {
            $companyUrl = \App\Filament\Resources\Companies\CompanyResource::getUrl('edit', ['record' => $company->id]);
        } elseif ($user?->can('viewAny', \App\Models\Company::class) ?? false) {
            $companyUrl = \App\Filament\Resources\Companies\CompanyResource::getUrl('index', ['tableSearch' => $company->name]);
        }
    }
@endphp

<div class="pt-1 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--color-rule)]">
    <p class="text-xs text-[var(--color-muted)]">
        Company verification is organization-level; registration approval is booking-level.
        @if (! $companyUrl)
            Only staff with company directory permissions can open or update organization verification records.
        @endif
    </p>

    @if ($companyUrl)
        <a
            href="{{ $companyUrl }}"
            class="ops-action-btn ops-action-secondary"
        >
            <span>View Company Verification</span>
        </a>
    @endif
</div>
