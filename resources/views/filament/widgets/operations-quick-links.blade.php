<x-filament-widgets::widget>
    @php
        $user = auth()->user();
        $roleName = $user?->roles?->first()?->name;
        $roleEnum = $roleName ? \App\Enums\StaffRole::tryFrom($roleName) : null;
        $roleLabel = $roleEnum?->label() ?? 'Staff Workspace';
        $roleSummary = match ($roleEnum) {
            \App\Enums\StaffRole::SuperAdministrator => 'Full administrative access across programmes, registrations, company verification, completions, finance, reports and system settings.',
            \App\Enums\StaffRole::TrainingAdministrator => 'Focused on training programmes, session schedules, completion confirmation and certificate issuance.',
            \App\Enums\StaffRole::RegistrationStaff => 'Focused on participant registrations, pending corporate approvals, company verification and participant records.',
            \App\Enums\StaffRole::FinanceStaff => 'Focused on payment settlement records, gateway reconciliation, refunds and financial reporting.',
            default => 'Manage training programmes, registrations and administrative tasks assigned to your role.',
        };
    @endphp
    <section class="operations-actions" aria-labelledby="quick-actions-title">
        <div class="operations-actions-header">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="quick-actions-title">Quick actions</h2>
                    <span class="work-metric-badge">{{ $roleLabel }}</span>
                </div>
                <p class="operations-subtitle mt-1">{{ $roleSummary }}</p>
            </div>
        </div>
        <div class="operations-actions-grid">
            @can('create', \App\Models\Training::class)
                <a class="ops-action-btn ops-action-primary" href="{{ route('filament.admin.resources.trainings.create') }}">
                    <svg class="ops-action-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M10 4.25v11.5M4.25 10h11.5" stroke-linecap="round"/>
                    </svg>
                    <span>Add training programme</span>
                </a>
            @endcan
            @can('create', \App\Models\TrainingSession::class)
                <a class="ops-action-btn ops-action-secondary" href="{{ route('filament.admin.resources.training-sessions.create') }}">
                    <svg class="ops-action-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <rect x="3.25" y="4.5" width="13.5" height="12.25" rx="2"/>
                        <path d="M6.5 3v3M13.5 3v3M3.25 8.25h13.5" stroke-linecap="round"/>
                    </svg>
                    <span>Create training session</span>
                </a>
            @endcan
            @can('registrations.view')
                <a class="ops-action-btn ops-action-secondary" href="{{ route('filament.admin.resources.registrations.index') }}">
                    <svg class="ops-action-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <rect x="3.5" y="3.5" width="13" height="13" rx="2"/>
                        <path d="M6.75 7.5h6.5M6.75 10.5h6.5M6.75 13.5h4" stroke-linecap="round"/>
                    </svg>
                    <span>Review registrations</span>
                </a>
            @endcan
            @can('companies.view')
                <a class="ops-action-btn ops-action-secondary" href="{{ route('filament.admin.resources.companies.index') }}">
                    <svg class="ops-action-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M3.75 16.5h12.5M5.25 16.5V5.25a1 1 0 011-1h5.5a1 1 0 011 1V16.5M12.75 8.5h2a1 1 0 011 1v7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Verify companies</span>
                </a>
            @endcan
            @can('certificates.view')
                <a class="ops-action-btn ops-action-secondary" href="{{ route('filament.admin.pages.completions') }}">
                    <svg class="ops-action-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M6.5 10.25l2.25 2.25 4.75-5" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="10" cy="10" r="6.75"/>
                    </svg>
                    <span>Training completions</span>
                </a>
            @endcan
            @if(\App\Filament\Pages\ReportsPage::canAccess())
                <a class="ops-action-btn ops-action-secondary" href="{{ route('filament.admin.pages.reports') }}">
                    <svg class="ops-action-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M4.5 15.5V9.5M10 15.5V4.5M15.5 15.5v-7" stroke-linecap="round"/>
                    </svg>
                    <span>View reports</span>
                </a>
            @endif
            @can('payments.view')
                <a class="ops-action-btn ops-action-secondary" href="{{ route('filament.admin.resources.payments.index') }}">
                    <svg class="ops-action-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <rect x="2.75" y="4.75" width="14.5" height="10.5" rx="2"/>
                        <path d="M2.75 8.25h14.5" stroke-linecap="round"/>
                    </svg>
                    <span>Payment records</span>
                </a>
            @endcan
        </div>
    </section>
</x-filament-widgets::widget>
