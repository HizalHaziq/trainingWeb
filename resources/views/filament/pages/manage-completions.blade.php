<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Session Selector & Governance Bar -->
        <x-filament::section>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div class="md:col-span-2 space-y-1">
                    <label for="session-select" class="block text-sm font-medium text-[var(--color-ink)] dark:text-[var(--color-ink-2)]">
                        Select training session
                    </label>
                    <select id="session-select" wire:model.live="sessionId" class="w-full rounded-lg border border-[var(--color-rule)] dark:border-[var(--color-rule)] bg-[var(--color-surface)] dark:bg-[var(--color-surface)] px-3 py-2 text-sm text-[var(--color-ink)] dark:text-[var(--color-ink)] focus:ring-2 focus:ring-[var(--color-focus)] focus:outline-none">
                        @forelse($this->sessions as $s)
                            <option value="{{ $s->id }}">
                                {{ $s->training->title }} — {{ $s->starts_at->timezone(config('training.display_timezone'))->format('d M Y') }} ({{ ucfirst($s->status->value) }})
                            </option>
                        @empty
                            <option value="">No training sessions available</option>
                        @endforelse
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    @if($this->session)
                        @if($this->session->completion_finalized_at)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-[var(--color-success-soft)] text-[var(--color-success)] border border-[var(--color-success)]">
                                <svg aria-hidden="true" class="w-4 h-4 text-[var(--color-success)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Completion records locked
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-[var(--color-info-soft)] text-[var(--color-info)] border border-[var(--color-info)]">
                                <svg aria-hidden="true" class="w-4 h-4 text-[var(--color-info)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                {{ $this->session->allowsCompletionReview() ? 'Completion review open' : 'Completion review unavailable for this session' }}
                            </span>
                        @endif
                    @endif
                </div>
            </div>

            @if($this->session)
                @php
                    $attendees = $this->attendees;
                    $totalCount = $attendees->count();
                    $completedCount = $attendees->filter(fn($a) => $a->completionRecord && in_array($a->completionRecord->status->value, ['completed', 'exempted'], true) && $a->completionRecord->isApproved())->count();
                    $certsIssued = $attendees->filter(fn($a) => $a->certificate && $a->certificate->isValid())->count();
                    $evalsCount = $attendees->filter(fn($a) => $a->evaluation && $a->evaluation->isSubmitted())->count();
                @endphp
                <div class="mt-4 pt-4 border-t border-[var(--color-rule)] dark:border-[var(--color-rule)] grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-2.5 rounded-lg bg-[var(--color-paper-2)] dark:bg-[var(--color-surface)] border border-[var(--color-rule)] dark:border-[var(--color-rule)]">
                        <span class="text-[var(--color-muted)] block">Confirmed participants</span>
                        <span class="font-bold text-[var(--color-ink)] dark:text-[var(--color-ink-2)] text-sm">{{ $totalCount }} participants</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-[var(--color-success-soft)] dark:bg-[var(--color-success-soft)] border border-[var(--color-success)] text-[var(--color-success)]">
                        <span class="text-[var(--color-success)] block">Staff-confirmed completed</span>
                        <span class="font-bold text-sm">{{ $completedCount }} / {{ $totalCount }}</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-[var(--color-accent-soft)] dark:bg-[var(--color-accent-soft)] border border-[var(--color-rule)] text-[var(--color-accent)]">
                        <span class="text-[var(--color-accent)] block">Certificates issued</span>
                        <span class="font-bold text-sm">{{ $certsIssued }} active</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-[var(--color-warning-soft)] dark:bg-[var(--color-warning-soft)] border border-[var(--color-warning)] text-[var(--color-warning)]">
                        <span class="text-[var(--color-warning)] block">Course evaluations</span>
                        <span class="font-bold text-sm">{{ $evalsCount }} responses</span>
                    </div>
                </div>
                <p class="mt-3 text-xs text-[var(--color-muted)]">
                    Completion requires explicit confirmation by authorized training staff. Certificate issuance remains gated by session conclusion, knowledge assessment (if required), financial clearance, confirmed registration, and course feedback (if required).
                </p>

                @can('certificates.manage')
                <!-- Action Toolbar -->
                <div class="mt-5 pt-4 border-t border-[var(--color-rule)] dark:border-[var(--color-rule)] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="syncSession" wire:loading.attr="disabled" wire:target="syncSession" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-[var(--color-paper-2)] hover:bg-[var(--color-paper-3)] disabled:opacity-60 text-[var(--color-ink)] border border-[var(--color-rule)] transition-colors">
                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Re-Evaluate Criteria
                        </button>
                        <button type="button" wire:confirm="Issue certificates for all currently eligible participants in this session?" wire:click="batchIssueEligible" wire:loading.attr="disabled" wire:target="batchIssueEligible" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-[var(--color-accent-fill)] hover:bg-[var(--color-accent-hover)] disabled:opacity-60 text-[var(--color-accent-ink)] shadow-xs transition-colors">
                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                            Batch Issue Eligible Certificates
                        </button>
                        <button type="button" wire:click="sendFeedbackInvites" wire:loading.attr="disabled" wire:target="sendFeedbackInvites" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-[var(--color-paper-2)] hover:bg-[var(--color-paper-3)] disabled:opacity-60 text-[var(--color-ink)] border border-[var(--color-rule)] transition-colors">
                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            Dispatch Feedback Invites
                        </button>
                    </div>

                    <div>
                        @if($this->session->completion_finalized_at)
                            <button
                                type="button"
                                x-data
                                @click="
                                    let reason = prompt('Please enter the administrative reason for reopening completions:');
                                    if (reason && reason.trim()) {
                                        $wire.reopenCompletions(reason.trim());
                                    }
                                "
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-[var(--color-warning-soft)] text-[var(--color-warning)] border border-[var(--color-warning)] hover:bg-[var(--color-warning-soft)] transition-colors"
                            >
                                <svg aria-hidden="true" class="w-4 h-4 text-[var(--color-warning)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                Reopen Completions
                            </button>
                        @else
                            <button
                                type="button"
                                @disabled(! $this->session->allowsCompletionReview()) wire:click="lockCompletions"
                                wire:confirm="Are you sure you want to finalize and lock all completions for this session? This seals the session record."
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-[var(--color-accent-fill)] text-[var(--color-accent-ink)] hover:bg-[var(--color-accent-hover)] shadow-xs transition-colors"
                            >
                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Finalize & Lock Completions
                            </button>
                        @endif
                    </div>
                </div>
                @endcan
            @endif
        </x-filament::section>

        <!-- Participant Completion Roster Table -->
        <x-filament::section>
            @if($this->attendees->isEmpty())
                <div class="py-12 text-center text-[var(--color-muted)]">
                    <p class="text-sm">No confirmed participants found for this session.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-[var(--color-rule)] dark:border-[var(--color-rule)] text-[var(--color-muted)] font-semibold">
                            <tr>
                                <th scope="col" class="py-3 px-3">Participant</th>
                                <th scope="col" class="py-3 px-3">Attendance</th>
                                <th scope="col" class="py-3 px-3">Assessment</th>
                                <th scope="col" class="py-3 px-3">Clearance</th>
                                <th scope="col" class="py-3 px-3">Feedback</th>
                                <th scope="col" class="py-3 px-3">Status</th>
                                <th scope="col" class="py-3 px-3">Certificate</th>
                                <th scope="col" class="py-3 px-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            @foreach($this->attendees as $att)
                                @php
                                    $record = $att->completionRecord;
                                    $cert = $att->certificate;
                                    $evalResult = \App\Services\CertificateEligibilityService::evaluate($att);
                                    $canModifyCompletion = $this->session->allowsCompletionReview() && ! $this->session->completion_finalized_at && ! ($record?->is_locked ?? false);
                                @endphp
                                <tr class="hover:bg-[var(--color-paper-2)] dark:hover:bg-[var(--color-surface)] transition-colors">
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-[var(--color-ink)] dark:text-[var(--color-ink)]">{{ $att->participant->full_name }}</div>
                                        <div class="text-sm text-[var(--color-muted)]">{{ $att->participant->email }}</div>
                                        @if($att->registration->sponsorship === 'company')
                                            <div class="text-sm text-[var(--color-accent)] dark:text-[var(--color-accent)] font-medium">{{ $att->registration->companyDisplayName() }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        <div>{{ $att->attendance?->status->label() ?? 'Not recorded' }}</div>
                                        @can('create', \App\Models\AttendanceRecord::class)
                                            @if($this->session->allowsAttendanceRecording() && ! $att->attendance?->is_locked)
                                                <x-filament::link
                                                    tag="button"
                                                    wire:click="mountAction('recordAttendance', { participant: {{ $att->id }} })"
                                                    aria-label="Edit attendance for {{ $att->participant->full_name }}"
                                                >
                                                    Edit attendance
                                                </x-filament::link>
                                            @endif
                                        @endcan
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="text-sm text-[var(--color-ink-2)]">
                                            {{ $evalResult['criteria']['assessment']['details'] }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">
                                        @if($evalResult['financial_cleared'])
                                            <span class="inline-flex items-center rounded-full bg-[var(--color-success-soft)] px-2 py-0.5 text-sm font-medium text-[var(--color-success)] border border-[var(--color-success)]">
                                                Cleared
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-[var(--color-warning-soft)] px-2 py-0.5 text-sm font-medium text-[var(--color-warning)] border border-[var(--color-warning)]">
                                                Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        @if($att->evaluation && $att->evaluation->isSubmitted())
                                            <span class="text-[var(--color-success)] font-medium text-sm">
                                                {{ $att->evaluation->averageRating() }} / 5.0
                                            </span>
                                        @else
                                            <span class="text-[var(--color-muted)] text-sm">Pending</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        @if($record)
                                            <span @class([
                                                'inline-flex items-center rounded-full px-2 py-0.5 text-sm font-semibold',
                                                'bg-[var(--color-success-soft)] text-[var(--color-success)]' => $record->status->value === 'completed',
                                                'bg-[var(--color-info-soft)] text-[var(--color-info)]' => $record->status->value === 'exempted',
                                                'bg-[var(--color-warning-soft)] text-[var(--color-warning)]' => $record->status->value === 'awaiting_review',
                                                'bg-[var(--color-paper-2)] text-[var(--color-ink)]' => $record->status->value === 'not_started' || $record->status->value === 'in_progress',
                                                'bg-[var(--color-error-soft)] text-[var(--color-error)]' => $record->status->value === 'not_completed' || $record->status->value === 'failed_assessment',
                                            ])>
                                                {{ $record->status->label() }}
                                            </span>
                                        @else
                                            <span class="text-[var(--color-muted)] text-sm">Awaiting review</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        @if($cert && $cert->isValid())
                                            <a href="{{ route('certificates.verify', ['verificationToken' => $cert->verification_token]) }}" target="_blank" class="font-mono text-[var(--color-accent)] hover:underline font-semibold block text-sm">
                                                {{ $cert->number }}
                                            </a>
                                            <span class="text-xs text-[var(--color-muted)]">{{ $cert->resolvedSourceType()->label() }}</span>
                                        @elseif($evalResult['is_eligible'])
                                            <span class="inline-flex items-center gap-1 rounded-full bg-[var(--color-success-soft)] px-2 py-0.5 text-sm font-semibold text-[var(--color-success)] border border-[var(--color-success)]">
                                                Eligible
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-[var(--color-paper-2)] px-2 py-0.5 text-sm font-medium text-[var(--color-ink-2)]" title="{{ implode('; ', $evalResult['reasons']) }}">
                                                Ineligible
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        @if($cert && $cert->isValid())
                                            <a href="{{ route('certificates.download', ['number' => $cert->number]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-md bg-[var(--color-paper-2)] hover:bg-[var(--color-paper-3)] text-[var(--color-ink)] transition-colors">
                                                Download PDF
                                            </a>
                                        @else
                                            @can('certificates.manage')
                                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                                    @if($evalResult['is_eligible'])
                                                        <button type="button" wire:click="issueCertificateAction({{ $att->id }})" wire:loading.attr="disabled" wire:target="issueCertificateAction({{ $att->id }})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-md bg-[var(--color-accent-fill)] hover:bg-[var(--color-accent-hover)] disabled:opacity-60 text-[var(--color-accent-ink)] transition-colors">
                                                            Issue Certificate
                                                        </button>
                                                        <button type="button" wire:click="openManualUploadModal({{ $att->id }})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-md bg-[var(--color-paper-2)] hover:bg-[var(--color-paper-3)] text-[var(--color-ink)] border border-[var(--color-rule)] transition-colors">
                                                            Upload PDF
                                                        </button>
                                                    @elseif($canModifyCompletion && ! $evalResult['criteria']['completion']['passed'])
                                                        <button type="button" wire:confirm="Confirm that you reviewed the evidence for this participant?" wire:click="approveCompletionAction({{ $att->id }})" wire:loading.attr="disabled" wire:target="approveCompletionAction({{ $att->id }})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-md bg-[var(--color-success-soft)] hover:bg-[var(--color-success)] hover:text-white disabled:opacity-60 text-[var(--color-success)] border border-[var(--color-success)] transition-colors">
                                                            Confirm completion
                                                        </button>
                                                        @if($record?->status?->value !== 'not_completed')
                                                            <button type="button" wire:click="markNotCompletedAction({{ $att->id }})" wire:loading.attr="disabled" wire:target="markNotCompletedAction({{ $att->id }})" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-md bg-[var(--color-paper-2)] hover:bg-[var(--color-paper-3)] disabled:opacity-60 text-[var(--color-ink-2)] border border-[var(--color-rule)] transition-colors">
                                                                Not completed
                                                            </button>
                                                        @endif
                                                    @else
                                                        <span class="text-sm text-[var(--color-muted)] italic">Requirements pending</span>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-sm text-[var(--color-muted)] italic">View only</span>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        @if($manualUploadRegPartId)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="manual-cert-modal-title">
                <div class="w-full max-w-lg rounded-xl bg-[var(--color-surface)] border border-[var(--color-rule)] p-6 shadow-xl space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 id="manual-cert-modal-title" class="text-base font-bold text-[var(--color-ink)]">Upload Manually Prepared Certificate PDF</h2>
                            <p class="mt-1 text-xs text-[var(--color-muted)]">Stored privately with SHA-256 verification and full eligibility enforcement.</p>
                        </div>
                        <button type="button" wire:click="closeManualUploadModal" class="text-sm text-[var(--color-muted)] hover:text-[var(--color-ink)]">Close</button>
                    </div>
                    <form wire:submit="submitManualCertificateUpload" class="space-y-4">
                        <div>
                            <label for="manual-cert-pdf" class="block text-xs font-semibold text-[var(--color-ink)] mb-1">Certificate PDF (max 5 MB, static PDF only)</label>
                            <input id="manual-cert-pdf" type="file" wire:model="manualCertificatePdf" accept="application/pdf,.pdf" required class="block w-full text-xs text-[var(--color-ink)] border border-[var(--color-rule)] rounded-lg p-2">
                        </div>
                        <div>
                            <label for="manual-cert-date" class="block text-xs font-semibold text-[var(--color-ink)] mb-1">Issue Date</label>
                            <input id="manual-cert-date" type="date" wire:model="manualIssuedAt" required class="block w-full text-xs text-[var(--color-ink)] border border-[var(--color-rule)] rounded-lg px-3 py-2">
                        </div>
                        <div>
                            <label for="manual-cert-notes" class="block text-xs font-semibold text-[var(--color-ink)] mb-1">Issuance Notes (optional)</label>
                            <textarea id="manual-cert-notes" wire:model="manualNotes" rows="2" maxlength="1000" class="block w-full text-xs text-[var(--color-ink)] border border-[var(--color-rule)] rounded-lg px-3 py-2" placeholder="Reference or manual preparation notes"></textarea>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="closeManualUploadModal" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-[var(--color-rule)] text-[var(--color-ink)]">Cancel</button>
                            <button type="submit" wire:loading.attr="disabled" class="px-4 py-1.5 text-xs font-semibold rounded-lg bg-[var(--color-accent-fill)] text-[var(--color-accent-ink)]">Validate & Issue Certificate</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>

