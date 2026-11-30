<x-public-layout title="Isolated F1 Prototype — Assessment Policy & Completions Review" description="Isolated Provisional F1 Assessment Management Prototype">
    <div class="mx-auto max-w-6xl py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--color-rule)] pb-4">
            <div>
                <span class="badge-accent">Isolated Provisional F1 · AUD-005 · Option A Dual Control</span>
                <h1 class="mt-2 text-2xl font-bold text-[var(--color-ink)]">Assessment Review & Certificate Eligibility</h1>
                <p class="mt-1 text-sm text-[var(--color-muted)]">
                    Isolated verification workspace (single original attempt · explicit passing score required · two-person approval · Stage 1 reissue refusal preserved).
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="/admin/completions" class="btn-secondary min-h-[44px] inline-flex items-center px-4 text-xs">Filament Completions</a>
                <a href="/admin" class="btn-secondary min-h-[44px] inline-flex items-center px-4 text-xs">Admin Dashboard</a>
            </div>
        </div>

        @if(session('stage2a_success'))
            <div class="mb-5 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900" role="status" data-stage2a-flash="success">
                {{ session('stage2a_success') }}
            </div>
        @endif
        @if(session('stage2a_error'))
            <div class="mb-5 rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900" role="alert" data-stage2a-flash="error">
                {{ session('stage2a_error') }}
            </div>
        @endif

        <div class="space-y-6">
            @forelse($attendees as $item)
                @php
                    $rp = $item['regPart'];
                    $session = $item['session'];
                    $training = $item['training'];
                    $record = $item['record'];
                    $eval = $item['evaluation'];
                    $cert = $item['currentCertificate'];
                    $assessStatus = $record?->getAttribute('assessment_status') ?? ($training->has_assessment ? 'pending' : 'not_required');
                    $enteredById = $record?->getAttribute('assessment_entered_by') ? (int) $record->getAttribute('assessment_entered_by') : null;
                    $approvedById = $record?->getAttribute('assessment_approved_by') ? (int) $record->getAttribute('assessment_approved_by') : null;
                    $enteredByName = $enteredById ? ($actorNames[$enteredById] ?? "User #{$enteredById}") : null;
                    $approvedByName = $approvedById ? ($actorNames[$approvedById] ?? "User #{$approvedById}") : null;
                    $logs = $record ? ($auditLogsByRecord->get($record->id) ?? collect()) : collect();
                    $isSamePerson = $enteredById !== null && $enteredById === $currentUserId;
                @endphp
                <section class="card-surface p-5 sm:p-6 shadow-xs" data-attendee-card="{{ $rp->id }}">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 border-b border-[var(--color-rule)] pb-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-[var(--color-ink)]">{{ $item['participant']->full_name }}</h2>
                                @if($training->has_assessment)
                                    @if($training->passing_score !== null)
                                        <span class="rounded-md bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">
                                            Assessment Required (Passing: {{ number_format((float) $training->passing_score, 2) }}%)
                                        </span>
                                    @else
                                        <span class="rounded-md bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-900" data-missing-passing-mark="{{ $rp->id }}">
                                            Missing Passing Score Configuration (Entry & Approval Blocked)
                                        </span>
                                    @endif
                                @else
                                    <span class="rounded-md bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                        Non-Assessment Training
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-xs text-[var(--color-muted)]">
                                {{ $training->title }}
                                · Session: {{ ucfirst($session->status->value) }}
                                · Attendance: {{ number_format((float) $eval['attendance_percentage'], 0) }}% ({{ $eval['attendance_finalized'] ? 'Finalized' : 'Not Finalized' }})
                                · Completion: <span data-completion-status="{{ $rp->id }}">{{ $record?->status?->label() ?? 'Unsynced' }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-md px-2.5 py-1 font-semibold {{ $eval['is_eligible'] ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-900' }}" data-eligibility-badge="{{ $rp->id }}">
                                {{ $eval['is_eligible'] ? 'Eligible for Certificate' : 'Certificate Blocked' }}
                            </span>
                            <span class="rounded-md bg-slate-100 px-2.5 py-1 font-semibold text-slate-800" data-assessment-status="{{ $rp->id }}">
                                Lifecycle: {{ ucfirst($assessStatus) }}
                                @if($assessStatus === 'approved' && $record)
                                    ({{ $record->assessment_passed ? 'PASSED' : 'FAILED' }})
                                @endif
                                @if($record && $record->assessment_score !== null)
                                    · {{ number_format((float) $record->assessment_score, 2) }}% · Attempt #{{ max(1, (int) $record->getAttribute('assessment_attempt')) }}/1
                                @endif
                            </span>
                        </div>
                    </div>

                    @if(!empty($eval['reasons']))
                        <p class="mt-3 text-xs text-red-800" data-blocker-reasons="{{ $rp->id }}">
                            Blockers: {{ implode(' ', $eval['reasons']) }}
                        </p>
                    @endif

                    @if($enteredByName || $approvedByName)
                        <div class="mt-2 flex flex-wrap gap-4 text-xs text-[var(--color-muted)]" data-actor-summary="{{ $rp->id }}">
                            @if($enteredByName)
                                <span>Entered/Submitted by: <strong class="text-[var(--color-ink)]">{{ $enteredByName }}</strong> ({{ $record?->getAttribute('assessment_entered_at') }})</span>
                            @endif
                            @if($approvedByName)
                                <span>Approved by: <strong class="text-[var(--color-ink)]">{{ $approvedByName }}</strong> ({{ $record?->getAttribute('assessment_approved_at') }})</span>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        @if($training->has_assessment)
                            @if($training->passing_score === null)
                                <div class="rounded-lg border border-red-300 bg-red-50/70 p-4 text-xs text-red-900 space-y-2 md:col-span-2" data-missing-threshold-warning="{{ $rp->id }}">
                                    <h3 class="font-bold uppercase tracking-wider">Passing Mark Not Configured</h3>
                                    <p>F1 Policy prohibits silent 60.00% fallbacks. Set an explicit passing score on the training before entering or approving scores.</p>
                                </div>
                            @elseif($assessStatus !== 'approved')
                                {{-- 1. Draft Entry & Submission Form --}}
                                <form method="POST" action="{{ route('stage2a.completions.score', ['regPart' => $rp->id]) }}" class="rounded-lg border border-[var(--color-rule)] p-3.5 bg-[var(--color-paper-2)]/40 space-y-2.5">
                                    @csrf
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-ink)]">1. Enter Score (Attempt 1 of 1)</h3>
                                    <div>
                                        <label class="block text-xs font-medium text-[var(--color-muted)]" for="score-{{ $rp->id }}">Score (0.00 – 100.00%)</label>
                                        <input id="score-{{ $rp->id }}" name="score" type="number" step="0.01" min="0" max="100" required
                                               value="{{ $record?->assessment_score }}"
                                               class="mt-1 min-h-[44px] w-full rounded-md border border-[var(--color-rule)] bg-white px-3 py-2 text-sm text-[var(--color-ink)]" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-[var(--color-muted)]" for="notes-{{ $rp->id }}">Entry / Correction Notes</label>
                                        <input id="notes-{{ $rp->id }}" name="notes" type="text" placeholder="Optional assessment remarks"
                                               class="mt-1 min-h-[44px] w-full rounded-md border border-[var(--color-rule)] bg-white px-3 py-2 text-sm text-[var(--color-ink)]" />
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 pt-1">
                                        <button type="submit" name="mode" value="draft" class="btn-secondary min-h-[44px] w-full text-xs py-2 px-3" data-save-draft="{{ $rp->id }}">
                                            Save Draft
                                        </button>
                                        <button type="submit" name="mode" value="submit" class="btn-primary min-h-[44px] w-full text-xs py-2 px-3" data-submit-score="{{ $rp->id }}">
                                            Submit Score
                                        </button>
                                    </div>
                                </form>

                                {{-- 2. Two-Person Reviewer Form (Approve or Reject/Return) --}}
                                <div class="rounded-lg border border-[var(--color-rule)] p-3.5 bg-[var(--color-paper-2)]/40 flex flex-col justify-between space-y-3">
                                    <div>
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-ink)]">2. Second-Person Review</h3>
                                        <p class="mt-1 text-xs text-[var(--color-muted)]">
                                            Option A Dual Control: reviewer cannot be score submitter. Requires finalized attendance &ge; {{ number_format((float) ($training->min_attendance_percentage ?? 80), 0) }}%.
                                        </p>
                                        @if($isSamePerson)
                                            <p class="mt-1.5 text-xs font-semibold text-amber-800" data-self-review-notice="{{ $rp->id }}">
                                                You submitted this score — a different administrator must review it.
                                            </p>
                                        @endif
                                    </div>

                                    <div class="space-y-2">
                                        <form method="POST" action="{{ route('stage2a.completions.approve', ['regPart' => $rp->id]) }}">
                                            @csrf
                                            <button type="submit" class="btn-primary min-h-[44px] w-full text-xs py-2" data-approve-score="{{ $rp->id }}">
                                                Approve Assessment ({{ number_format((float) $training->passing_score, 2) }}% Pass Mark)
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('stage2a.completions.reject', ['regPart' => $rp->id]) }}" class="space-y-1.5 pt-2 border-t border-[var(--color-rule)]">
                                            @csrf
                                            <label class="block text-xs font-medium text-[var(--color-muted)]" for="reject-reason-{{ $rp->id }}">Return Reason (&ge; 5 chars)</label>
                                            <input id="reject-reason-{{ $rp->id }}" name="reason" type="text" placeholder="Explain correction needed..."
                                                   class="min-h-[44px] w-full rounded-md border border-[var(--color-rule)] bg-white px-3 py-2 text-xs text-[var(--color-ink)]" />
                                            <button type="submit" class="btn-secondary min-h-[44px] w-full text-xs py-2" data-reject-score="{{ $rp->id }}">
                                                Reject / Return for Correction
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @else
                                {{-- Approved Assessment State + Audited Amendment Form (when no certificate issued) --}}
                                <div class="rounded-lg border border-[var(--color-rule)] p-3.5 bg-[var(--color-paper-2)]/40 space-y-2">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-ink)]">Approved Outcome (Finalized)</h3>
                                    <p class="text-xs text-[var(--color-ink)]">
                                        Score: <strong>{{ number_format((float) $record->assessment_score, 2) }}%</strong> ·
                                        @if($record->assessment_passed)
                                            <span class="text-emerald-800 font-semibold">Passed (&ge; {{ number_format((float) $training->passing_score, 2) }}%)</span>
                                        @else
                                            <span class="text-red-800 font-semibold">Failed (&lt; {{ number_format((float) $training->passing_score, 2) }}%) — Reassessment disabled</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-[var(--color-muted)]">Single original attempt (#1). Reassessments require separate policy approval.</p>
                                </div>

                                @if(!$cert)
                                    <form method="POST" action="{{ route('stage2a.completions.amend', ['regPart' => $rp->id]) }}" class="rounded-lg border border-amber-300 bg-amber-50/40 p-3.5 space-y-2">
                                        @csrf
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-ink)]">Amend Approved Score (Error Correction)</h3>
                                        <p class="text-xs text-[var(--color-muted)]">Preserves audit trail &amp; resets approval for second-person re-approval.</p>
                                        <div>
                                            <label class="block text-xs font-medium text-[var(--color-muted)]" for="amend-score-{{ $rp->id }}">Corrected Score (0.00 – 100.00%)</label>
                                            <input id="amend-score-{{ $rp->id }}" name="score" type="number" step="0.01" min="0" max="100" required
                                                   class="mt-1 min-h-[44px] w-full rounded-md border border-[var(--color-rule)] bg-white px-3 py-2 text-sm text-[var(--color-ink)]" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-[var(--color-muted)]" for="amend-reason-{{ $rp->id }}">Amendment Reason (&ge; 5 chars)</label>
                                            <input id="amend-reason-{{ $rp->id }}" name="reason" type="text" required placeholder="Document correction reason..."
                                                   class="mt-1 min-h-[44px] w-full rounded-md border border-[var(--color-rule)] bg-white px-3 py-2 text-xs text-[var(--color-ink)]" />
                                        </div>
                                        <button type="submit" class="btn-secondary min-h-[44px] w-full text-xs py-2" data-amend-score="{{ $rp->id }}">
                                            Amend &amp; Reset for Re-Approval
                                        </button>
                                    </form>
                                @else
                                    <div class="rounded-lg border border-[var(--color-rule)] p-3.5 bg-[var(--color-paper-2)]/40 text-xs text-[var(--color-muted)]">
                                        <h3 class="font-bold uppercase tracking-wider text-[var(--color-ink)]">Post-Certification Lock</h3>
                                        <p class="mt-1.5">Active certificate already issued; assessment scores are locked against amendment.</p>
                                    </div>
                                @endif
                            @endif
                        @endif

                        {{-- 3. First-Time Certificate Issuance Column (Stage 1 Reissue Refusal Preserved) --}}
                        <div class="rounded-lg border border-[var(--color-rule)] p-3.5 bg-[var(--color-paper-2)]/40 flex flex-col justify-between space-y-3">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-ink)]">Certificate Status</h3>
                                @if($cert)
                                    <p class="mt-1.5 text-xs text-[var(--color-ink)]">
                                        Issued: <span class="font-mono font-bold">{{ $cert->number }}</span> (v{{ $cert->version }} · {{ ucfirst($cert->status->value) }})
                                    </p>
                                    <p class="mt-1 text-xs text-[var(--color-muted)]">
                                        Reissue &amp; multi-version replacement remain inactive pending Approval F2.
                                    </p>
                                @else
                                    <p class="mt-1.5 text-xs text-[var(--color-muted)]">No certificate issued yet for this attendee.</p>
                                @endif
                            </div>
                            @if($cert)
                                <div class="space-y-2">
                                    <a href="{{ route('certificates.verify', ['verificationToken' => $cert->verification_token]) }}" target="_blank" class="btn-secondary min-h-[44px] w-full inline-flex items-center justify-center text-xs py-2" data-public-verify="{{ $rp->id }}">
                                        Open Public Verification
                                    </a>
                                    <form method="POST" action="{{ route('stage2a.completions.issue', ['regPart' => $rp->id]) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary min-h-[44px] w-full text-xs py-2 opacity-80" data-duplicate-issue="{{ $rp->id }}">
                                            Verify Duplicate / Reissue Refusal
                                        </button>
                                    </form>
                                </div>
                            @else
                                <form method="POST" action="{{ route('stage2a.completions.issue', ['regPart' => $rp->id]) }}">
                                    @csrf
                                    <button type="submit" class="btn-primary min-h-[44px] w-full text-xs py-2" data-issue-cert="{{ $rp->id }}">
                                        Issue Initial Certificate
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if($logs->isNotEmpty())
                        <div class="mt-4 pt-3 border-t border-[var(--color-rule)]" data-audit-history="{{ $rp->id }}">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-muted)]">Immutable Assessment Audit History ({{ $logs->count() }})</h3>
                            <ul class="mt-2 space-y-1.5 text-xs text-[var(--color-ink)]">
                                @foreach($logs as $log)
                                    @php
                                        $actorLabel = $log->user_id ? ($actorNames[(int) $log->user_id] ?? "User #{$log->user_id}") : 'System';
                                        $meta = $log->metadata ?? [];
                                    @endphp
                                    <li class="rounded border border-[var(--color-rule)] bg-white/80 px-3 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                        <div>
                                            <span class="font-mono font-semibold text-[var(--color-accent)]">{{ $log->event }}</span>
                                            <span>by <strong>{{ $actorLabel }}</strong></span>
                                            @if(isset($meta['previous_score'], $meta['new_score']))
                                                <span>({{ number_format((float) $meta['previous_score'], 2) }}% &rarr; {{ number_format((float) $meta['new_score'], 2) }}%)</span>
                                            @elseif(isset($meta['new_score']))
                                                <span>({{ number_format((float) $meta['new_score'], 2) }}%)</span>
                                            @elseif(isset($meta['score']))
                                                <span>({{ number_format((float) $meta['score'], 2) }}%)</span>
                                            @endif
                                            @if(!empty($meta['reason']))
                                                <span class="text-[var(--color-muted)]">— Reason: "{{ $meta['reason'] }}"</span>
                                            @elseif(!empty($meta['notes']))
                                                <span class="text-[var(--color-muted)]">— Notes: "{{ $meta['notes'] }}"</span>
                                            @endif
                                        </div>
                                        <span class="font-mono text-[11px] text-[var(--color-muted)]">{{ $log->created_at?->toDateTimeString() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>
            @empty
                <div class="card-surface p-8 text-center text-sm text-[var(--color-muted)]">
                    No eligible session attendees seeded in isolated F1/Stage 2A environment.
                </div>
            @endforelse
        </div>
    </div>
</x-public-layout>
