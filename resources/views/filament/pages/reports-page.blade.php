<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Report Selector Tabs & Filter Bar -->
        <x-filament::section class="no-print">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-1.5 border-b border-[var(--color-rule)] dark:border-[var(--color-rule)] pb-3">
                    @php
                        $reports = $this->availableReports;
                    @endphp
                    @foreach($reports as $key => $label)
                        <button type="button" 
                                wire:click="setReport('{{ $key }}')"
                                aria-pressed="{{ $activeReport === $key ? 'true' : 'false' }}"
                                class="px-3 py-1.5 text-xs font-medium rounded-md transition
                                    {{ $activeReport === $key 
                                        ? 'bg-[var(--color-accent-fill)] text-[var(--color-accent-ink)] shadow-sm' 
                                        : 'text-[var(--color-ink-2)] dark:text-[var(--color-ink-2)] hover:bg-[var(--color-paper-2)] dark:hover:bg-[var(--color-surface)]' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                @if($activeReport === 'registrations')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label for="report-start-date" class="block text-xs font-medium text-[var(--color-ink-2)] dark:text-[var(--color-muted)] mb-1">Start date</label>
                            <input id="report-start-date" aria-describedby="report-date-help @error('startDate') report-start-date-error @enderror" @error('startDate') aria-invalid="true" @enderror type="date" wire:model.live="startDate" class="w-full text-xs rounded-md border-[var(--color-rule)] dark:border-[var(--color-rule)] dark:bg-[var(--color-surface)]">
                        </div>
                        <div>
                            <label for="report-end-date" class="block text-xs font-medium text-[var(--color-ink-2)] dark:text-[var(--color-muted)] mb-1">End date</label>
                            <input id="report-end-date" aria-describedby="report-date-help @error('endDate') report-end-date-error @enderror" @error('endDate') aria-invalid="true" @enderror type="date" wire:model.live="endDate" class="w-full text-xs rounded-md border-[var(--color-rule)] dark:border-[var(--color-rule)] dark:bg-[var(--color-surface)]">
                        </div>
                    </div>
                    <p id="report-date-help" class="text-xs text-[var(--color-muted)]">Dates use Malaysia calendar days (MYT).</p>
                    @error('startDate')<p id="report-start-date-error" class="text-sm text-danger-600" role="alert">{{ $message }}</p>@enderror
                    @error('endDate')<p id="report-end-date-error" class="text-sm text-danger-600" role="alert">{{ $message }}</p>@enderror
                @endif
            </div>
        </x-filament::section>

        <!-- Printable Report Header -->
        <div class="p-4 bg-[var(--color-surface)] dark:bg-[var(--color-surface)] rounded-lg border border-[var(--color-rule)] dark:border-[var(--color-rule)] space-y-4">
            <div class="flex items-center justify-between border-b border-[var(--color-rule)] dark:border-[var(--color-rule)] pb-3">
                <div>
                    <h2 class="text-lg font-bold text-[var(--color-ink)] dark:text-[var(--color-ink)]">
                        {{ $reports[$activeReport] ?? 'Operational report' }}
                    </h2>
                    <p class="text-xs text-[var(--color-muted)]">Generated on {{ now()->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT</p>
                </div>
                <div class="text-right text-xs text-[var(--color-muted)]">
                    <span>{{ config('app.name') }}</span>
                </div>
            </div>

            <!-- 1. Registration Summary -->
            @if($activeReport === 'registrations')
                @php $summary = $this->reportData; @endphp
                <div class="grid grid-cols-3 gap-3 mb-4">
                    <div class="p-3 bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] rounded-lg">
                        <span class="text-xs text-[var(--color-muted)] block">Total registrations</span>
                        <span class="text-xl font-bold text-[var(--color-ink)] dark:text-[var(--color-ink)]">{{ $summary['total_registrations'] }}</span>
                    </div>
                    <div class="p-3 bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] rounded-lg">
                        <span class="text-xs text-[var(--color-muted)] block">Seats reserved</span>
                        <span class="text-xl font-bold text-[var(--color-ink)] dark:text-[var(--color-ink)]">{{ $summary['total_seats'] }}</span>
                    </div>
                    <div class="p-3 bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] rounded-lg">
                        <span class="text-xs text-[var(--color-muted)] block">Total fees</span>
                        <span class="text-xl font-bold text-[var(--color-ink)] dark:text-[var(--color-ink)]">RM {{ number_format($summary['total_cents'] / 100, 2) }}</span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                        <thead>
                            <tr class="bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] font-semibold text-[var(--color-ink-2)] dark:text-[var(--color-muted)]">
                                <th scope="col" class="py-2.5 px-3">Reference</th>
                                <th scope="col" class="py-2.5 px-3">Programme</th>
                                <th scope="col" class="py-2.5 px-3">Schedule</th>
                                <th scope="col" class="py-2.5 px-3">Registrant</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Seats</th>
                                <th scope="col" class="py-2.5 px-3">Amount (MYR)</th>
                                <th scope="col" class="py-2.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($summary['records'] as $r)
                                <tr>
                                    <td class="py-2.5 px-3 font-mono font-medium">{{ $r->reference }}</td>
                                    <td class="py-2.5 px-3">{{ $r->session?->training?->title ?? '—' }}</td>
                                    <td class="py-2.5 px-3">{{ $r->session?->starts_at?->timezone(config('training.display_timezone'))->format('d M Y, H:i') ?? '—' }}</td>
                                    <td class="py-2.5 px-3">{{ $r->user?->name ?? '—' }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold">{{ $r->seat_count }}</td>
                                    <td class="py-2.5 px-3">RM {{ number_format($r->total_cents / 100, 2) }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2 py-0.5 rounded text-xs font-medium bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] text-[var(--color-ink)] dark:text-[var(--color-ink-2)]">
                                            {{ ucfirst(str_replace('_', ' ', $r->status->value)) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 text-center text-[var(--color-muted)]">No registrations found for the selected date range.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            <!-- 2. Programme Popularity -->
            @elseif($activeReport === 'popularity')
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                        <thead>
                            <tr class="bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] font-semibold text-[var(--color-ink-2)] dark:text-[var(--color-muted)]">
                                <th scope="col" class="py-2.5 px-3">Programme title</th>
                                <th scope="col" class="py-2.5 px-3">Category</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Sessions</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Registrations</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Confirmed seats</th>
                                <th scope="col" class="py-2.5 px-3 text-right">Confirmed fees incl. test bookings (MYR)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($this->reportData as $p)
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-[var(--color-ink)] dark:text-[var(--color-ink)]">{{ $p->title }}</td>
                                    <td class="py-2.5 px-3 text-[var(--color-muted)]">{{ $p->category }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $p->session_count }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $p->total_registrations }}</td>
                                    <td class="py-2.5 px-3 text-center font-bold text-[var(--color-accent)] dark:text-[var(--color-accent)]">{{ $p->confirmed_seats }}</td>
                                    <td class="py-2.5 px-3 text-right font-medium">RM {{ number_format($p->total_revenue_cents / 100, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-6 text-center text-[var(--color-muted)]">No training programmes recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            <!-- 3. Registration Count by Session -->
            @elseif($activeReport === 'session_counts')
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                        <thead>
                            <tr class="bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] font-semibold text-[var(--color-ink-2)] dark:text-[var(--color-muted)]">
                                <th scope="col" class="py-2.5 px-3">Session</th>
                                <th scope="col" class="py-2.5 px-3">Schedule date</th>
                                <th scope="col" class="py-2.5 px-3">Venue</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Capacity</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Confirmed</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Pending</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Available</th>
                                <th scope="col" class="py-2.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($this->reportData as $s)
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold">{{ $s->training_title }}</td>
                                    <td class="py-2.5 px-3">{{ $s->starts_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }}</td>
                                    <td class="py-2.5 px-3">{{ $s->venue }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $s->capacity }}</td>
                                    <td class="py-2.5 px-3 text-center font-bold text-[var(--color-success)]">{{ $s->confirmed_seats }}</td>
                                    <td class="py-2.5 px-3 text-center text-[var(--color-warning)]">{{ $s->pending_seats }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold">{{ $s->available_seats }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2 py-0.5 rounded text-xs bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)]">{{ ucfirst($s->status) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="py-6 text-center text-[var(--color-muted)]">No training sessions recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            <!-- 4. Company Sponsorship -->
            @elseif($activeReport === 'company_sponsorship')
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                        <thead>
                            <tr class="bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] font-semibold text-[var(--color-ink-2)] dark:text-[var(--color-muted)]">
                                <th scope="col" class="py-2.5 px-3">Company name</th>
                                <th scope="col" class="py-2.5 px-3">SSM registration no</th>
                                <th scope="col" class="py-2.5 px-3">Contact person</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Registrations</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Pending review</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Sponsored seats</th>
                                <th scope="col" class="py-2.5 px-3 text-right">Total billed (MYR)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($this->reportData as $cs)
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold">{{ $cs->company_name }}</td>
                                    <td class="py-2.5 px-3 font-mono text-[var(--color-muted)]">{{ $cs->reg_no }}</td>
                                    <td class="py-2.5 px-3">{{ $cs->contact_person }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $cs->total_registrations }}</td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded text-xs {{ $cs->pending_approvals > 0 ? 'bg-[var(--color-warning-soft)] text-[var(--color-warning)] font-bold' : 'text-[var(--color-muted)]' }}">
                                            {{ $cs->pending_approvals }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-bold text-[var(--color-accent)] dark:text-[var(--color-accent)]">{{ $cs->total_sponsored_seats }}</td>
                                    <td class="py-2.5 px-3 text-right font-medium">RM {{ number_format($cs->total_billed_cents / 100, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 text-center text-[var(--color-muted)]">No company sponsorship records found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            <!-- 6. Cancellations & Rejections -->
            @elseif($activeReport === 'cancellations_rejections')
                @php $data = $this->reportData; @endphp
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="p-3 bg-[var(--color-error-soft)] dark:bg-[var(--color-error-soft)] rounded-lg">
                        <span class="text-xs text-[var(--color-error)] block">Total cancellations</span>
                        <span class="text-xl font-bold text-[var(--color-error)] dark:text-[var(--color-error)]">{{ $data['cancelled_count'] }}</span>
                    </div>
                    <div class="p-3 bg-[var(--color-warning-soft)] dark:bg-[var(--color-warning-soft)] rounded-lg">
                        <span class="text-xs text-[var(--color-warning)] block">Total staff rejections</span>
                        <span class="text-xl font-bold text-[var(--color-warning)] dark:text-[var(--color-warning)]">{{ $data['rejected_count'] }}</span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                        <thead>
                            <tr class="bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] font-semibold text-[var(--color-ink-2)] dark:text-[var(--color-muted)]">
                                <th scope="col" class="py-2.5 px-3">Reference</th>
                                <th scope="col" class="py-2.5 px-3">Programme</th>
                                <th scope="col" class="py-2.5 px-3">Registrant</th>
                                <th scope="col" class="py-2.5 px-3">Status</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Seats</th>
                                <th scope="col" class="py-2.5 px-3">Recorded reason</th>
                                <th scope="col" class="py-2.5 px-3">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($data['records'] as $cr)
                                <tr>
                                    <td class="py-2.5 px-3 font-mono font-medium">{{ $cr->reference }}</td>
                                    <td class="py-2.5 px-3">{{ $cr->session?->training?->title ?? '—' }}</td>
                                    <td class="py-2.5 px-3">{{ $cr->user?->name ?? '—' }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2 py-0.5 rounded text-xs font-medium {{ $cr->status->value === 'cancelled' ? 'bg-[var(--color-error-soft)] text-[var(--color-error)]' : 'bg-[var(--color-warning-soft)] text-[var(--color-warning)]' }}">
                                            {{ ucfirst($cr->status->value) }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">{{ $cr->seat_count }}</td>
                                    <td class="py-2.5 px-3 text-[var(--color-ink-2)] dark:text-[var(--color-muted)] italic">{{ $cr->rejection_reason ?? $cr->cancellation_reason ?? 'No reason recorded' }}</td>
                                    <td class="py-2.5 px-3">{{ $cr->updated_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 text-center text-[var(--color-muted)]">No cancellations or rejections recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            <!-- 7. Capacity Utilization -->
            @elseif($activeReport === 'capacity')
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                        <thead>
                            <tr class="bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] font-semibold text-[var(--color-ink-2)] dark:text-[var(--color-muted)]">
                                <th scope="col" class="py-2.5 px-3">Session programme</th>
                                <th scope="col" class="py-2.5 px-3">Schedule</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Capacity</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Reserved</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Available</th>
                                <th scope="col" class="py-2.5 px-3">Utilization (%)</th>
                                <th scope="col" class="py-2.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($this->reportData as $cu)
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold">{{ $cu->training_title }}</td>
                                    <td class="py-2.5 px-3">{{ $cu->starts_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $cu->capacity }}</td>
                                    <td class="py-2.5 px-3 text-center font-bold text-[var(--color-accent)] dark:text-[var(--color-accent)]">{{ $cu->reserved_seats }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $cu->available_seats }}</td>
                                    <td class="py-2.5 px-3">
                                        <div class="flex items-center gap-2">
                                            <div class="w-16 bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] rounded-full h-2 overflow-hidden">
                                                <div class="bg-[var(--color-accent-fill)] h-2 rounded-full" style="width: {{ min(100, $cu->utilization_rate) }}%"></div>
                                            </div>
                                            <span class="font-medium">{{ $cu->utilization_rate }}%</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2 py-0.5 rounded text-xs bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)]">{{ ucfirst($cu->status) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 text-center text-[var(--color-muted)]">No active sessions available for capacity reporting.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            <!-- 8. Pending Payments -->
            @elseif($activeReport === 'pending_payments')
                @php $pay = $this->reportData; @endphp
                <div class="grid gap-3 mb-4 sm:grid-cols-3">
                    <div class="p-3 bg-[var(--color-warning-soft)] dark:bg-[var(--color-warning-soft)] rounded-lg">
                        <span class="text-xs text-[var(--color-warning)] block">Pending payment records</span>
                        <span class="text-xl font-bold text-[var(--color-warning)] dark:text-[var(--color-warning)]">{{ $pay['count'] }}</span>
                    </div>
                    <div class="p-3 bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] rounded-lg">
                        <span class="text-xs text-[var(--color-muted)] block">Pending business payments</span>
                        <span class="text-xl font-bold text-[var(--color-ink)] dark:text-[var(--color-ink)]">RM {{ number_format($pay['business_pending_cents'] / 100, 2) }}</span>
                    </div>
                    <div class="p-3 bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] rounded-lg">
                        <span class="text-xs text-[var(--color-muted)] block">Pending TEST payments</span>
                        <span class="text-xl font-bold text-[var(--color-ink)] dark:text-[var(--color-ink)]">RM {{ number_format($pay['test_pending_cents'] / 100, 2) }}</span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                        <thead>
                            <tr class="bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] font-semibold text-[var(--color-ink-2)] dark:text-[var(--color-muted)]">
                                <th scope="col" class="py-2.5 px-3">Payment ref</th>
                                <th scope="col" class="py-2.5 px-3">Registration</th>
                                <th scope="col" class="py-2.5 px-3">Training programme</th>
                                <th scope="col" class="py-2.5 px-3">Applicant / Company</th>
                                <th scope="col" class="py-2.5 px-3 text-right">Amount (MYR)</th>
                                <th scope="col" class="py-2.5 px-3">Created</th>
                                <th scope="col" class="py-2.5 px-3">Payment mode</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($pay['records'] as $pp)
                                <tr>
                                    <td class="py-2.5 px-2.5 font-mono font-medium break-all">{{ $pp->reference }}</td>
                                    <td class="py-2.5 px-2.5 font-mono break-all">{{ $pp->registration?->reference ?? '—' }}</td>
                                    <td class="py-2.5 px-2.5">{{ $pp->registration?->session?->training?->title ?? '—' }}</td>
                                    <td class="py-2.5 px-2.5">
                                        {{ $pp->registration?->company?->name ?? $pp->registration?->user?->name ?? '—' }}
                                    </td>
                                    <td class="py-2.5 px-2.5 text-right font-semibold whitespace-nowrap">RM {{ number_format($pp->amount_cents / 100, 2) }}</td>
                                    <td class="py-2.5 px-2.5 text-[var(--color-muted)]">{{ $pp->created_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }}</td>
                                    <td class="py-2.5 px-2.5">
                                        <span @class([
                                            'inline-flex items-center rounded px-2 py-0.5 text-xs font-semibold',
                                            'bg-[var(--color-warning-soft)] text-[var(--color-warning)]' => $pp->isSandbox(),
                                            'bg-[var(--color-paper-2)] text-[var(--color-ink)]' => ! $pp->isSandbox(),
                                        ])>
                                            {{ $pp->isSandbox() ? 'TEST' : 'Business' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 text-center text-[var(--color-muted)]">No pending payments found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            <!-- 8. Completion Summary -->
            @elseif($activeReport === 'completions')
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs divide-y divide-slate-200 dark:divide-slate-800">
                        <thead>
                            <tr class="bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] font-semibold text-[var(--color-ink-2)] dark:text-[var(--color-muted)]">
                                <th scope="col" class="py-2.5 px-3">Session programme</th>
                                <th scope="col" class="py-2.5 px-3">Trainer</th>
                                <th scope="col" class="py-2.5 px-3">Completed at</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Enrolled</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Completed</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Valid certificates</th>
                                <th scope="col" class="py-2.5 px-3">Completion rate (%)</th>
                                <th scope="col" class="py-2.5 px-3 text-center">Completion status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($this->reportData as $cp)
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold">{{ $cp->training_title }}</td>
                                    <td class="py-2.5 px-3 text-[var(--color-ink-2)] dark:text-[var(--color-muted)]">{{ $cp->instructor }}</td>
                                    <td class="py-2.5 px-3">{{ $cp->completed_at ? $cp->completed_at->timezone(config('training.display_timezone'))->format('d M Y') : '—' }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $cp->enrolled_participants }}</td>
                                    <td class="py-2.5 px-3 text-center font-bold text-[var(--color-accent)] dark:text-[var(--color-accent)]">{{ $cp->completed_participants }}</td>
                                    <td class="py-2.5 px-3 text-center">{{ $cp->valid_certificates }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="font-medium {{ $cp->completion_rate >= 80 ? 'text-[var(--color-success)]' : 'text-[var(--color-ink)] dark:text-[var(--color-ink-2)]' }}">
                                            {{ $cp->completion_rate }}%
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded text-xs {{ $cp->is_completion_finalized ? 'bg-[var(--color-success-soft)] text-[var(--color-success)]' : 'bg-[var(--color-paper-2)] text-[var(--color-ink-2)]' }}">
                                            {{ $cp->is_completion_finalized ? 'Finalized' : 'Open' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="py-6 text-center text-[var(--color-muted)]">No completed sessions recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>

