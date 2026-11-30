<x-public-layout title="Stage 2A Prototype — Certificate Version Management" description="Isolated Stage 2A Certificate Versioning & Reissue Prototype">
    <div class="mx-auto max-w-5xl py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--color-rule)] pb-4">
            <div>
                <span class="badge-accent">Isolated Stage 2A Prototype · AUD-007</span>
                <h1 class="mt-2 text-2xl font-bold text-[var(--color-ink)]">Certificate {{ $certificate->number }} (Version {{ $certificate->version }})</h1>
                <p class="mt-1 text-xs text-[var(--color-muted)]">Participant: {{ $certificate->snapshot['participant_name'] ?? $certificate->participant?->full_name }} · Programme: {{ $certificate->snapshot['training_title'] ?? $certificate->training?->title }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('stage2a.completions.index') }}" class="btn-secondary text-xs">Back to Completions</a>
                <a href="{{ route('stage2a.verify', ['verificationToken' => $certificate->verification_token]) }}" target="_blank" class="btn-secondary text-xs" data-verify-link>Verify Public Link</a>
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

        <div class="grid gap-6 lg:grid-cols-2 mb-8">
            <div class="card-surface p-6 shadow-xs">
                <h2 class="text-sm font-bold uppercase tracking-wider text-[var(--color-ink)]">Current Record Summary</h2>
                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between gap-4 border-b border-[var(--color-rule)] pb-2">
                        <dt class="text-[var(--color-muted)]">Status</dt>
                        <dd class="font-bold" data-cert-effective-status>{{ strtoupper($effectiveStatus) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-[var(--color-rule)] pb-2">
                        <dt class="text-[var(--color-muted)]">Version / Current</dt>
                        <dd class="font-mono font-semibold text-[var(--color-ink)]">v{{ $certificate->version }} ({{ $certificate->is_current ? 'Current Active' : 'Historical Archive' }})</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-[var(--color-rule)] pb-2">
                        <dt class="text-[var(--color-muted)]">PDF Storage Path</dt>
                        <dd class="font-mono text-xs text-[var(--color-ink)]">{{ $certificate->file_path }}</dd>
                    </div>
                    @if($certificate->previous_certificate_id)
                        <div class="flex justify-between gap-4 border-b border-[var(--color-rule)] pb-2">
                            <dt class="text-[var(--color-muted)]">Supersedes</dt>
                            <dd class="font-mono text-xs text-[var(--color-ink)]">{{ $certificate->previousCertificate?->number }} (v{{ $certificate->previousCertificate?->version }})</dd>
                        </div>
                    @endif
                    @if($certificate->reissue_reason)
                        <div class="flex justify-between gap-4 border-b border-[var(--color-rule)] pb-2">
                            <dt class="text-[var(--color-muted)]">Reissue Reason</dt>
                            <dd class="text-xs text-[var(--color-ink)]">{{ $certificate->reissue_reason }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="space-y-4">
                @if($effectiveStatus === 'valid' || $effectiveStatus === 'expired')
                    <form method="POST" action="{{ route('stage2a.certificates.reissue', ['certificate' => $certificate->id]) }}" class="card-surface p-6 shadow-xs space-y-3" data-reissue-form>
                        @csrf
                        <input type="hidden" name="reissue_request_id" value="{{ $reissueRequestUuid }}" />
                        <input type="hidden" name="expected_current_certificate_id" value="{{ $certificate->id }}" />
                        <h2 class="text-sm font-bold uppercase tracking-wider text-[var(--color-ink)]">Authorized Reissue</h2>
                        <p class="text-xs text-[var(--color-muted)]">Creates version {{ $certificate->version + 1 }} with a new certificate number, token, and PDF while preserving this record as Superseded.</p>
                        <div>
                            <label class="block text-xs font-medium text-[var(--color-muted)]" for="reissue_reason">Mandatory Reissue Reason</label>
                            <textarea id="reissue_reason" name="reissue_reason" rows="2" required minlength="5" placeholder="Describe authorized correction or replacement reason"
                                      class="mt-1 w-full rounded-md border border-[var(--color-rule)] bg-white px-3 py-2 text-sm text-[var(--color-ink)]"></textarea>
                        </div>
                        <button type="submit" class="btn-primary w-full text-xs py-2" data-submit-reissue>
                            Supersede & Issue Version {{ $certificate->version + 1 }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('stage2a.certificates.revoke', ['certificate' => $certificate->id]) }}" class="card-surface p-6 shadow-xs space-y-3" data-revoke-form>
                        @csrf
                        <h2 class="text-sm font-bold uppercase tracking-wider text-red-800">Permanent Revocation</h2>
                        <div>
                            <label class="block text-xs font-medium text-[var(--color-muted)]" for="revocation_reason">Mandatory Revocation Reason</label>
                            <input id="revocation_reason" name="revocation_reason" type="text" required minlength="5" placeholder="Describe formal revocation reason"
                                   class="mt-1 w-full rounded-md border border-[var(--color-rule)] bg-white px-3 py-2 text-sm text-[var(--color-ink)]" />
                        </div>
                        <button type="submit" class="w-full rounded-lg border border-red-300 bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700" data-submit-revoke>
                            Revoke Current Certificate
                        </button>
                    </form>
                @else
                    <div class="card-surface p-6 shadow-xs text-sm text-[var(--color-muted)]">
                        Historical ({{ strtoupper($effectiveStatus) }}) records are read-only archive entries.
                    </div>
                @endif
            </div>
        </div>

        <section class="card-surface p-6 shadow-xs">
            <h2 class="text-sm font-bold uppercase tracking-wider text-[var(--color-ink)] mb-4">Complete Version Chain History</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--color-rule)] text-left text-xs">
                    <thead>
                        <tr class="text-[var(--color-muted)] uppercase">
                            <th class="py-2 pr-4">Version</th>
                            <th class="py-2 pr-4">Number</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 pr-4">Current</th>
                            <th class="py-2 pr-4">Issued</th>
                            <th class="py-2 pr-4">Reason</th>
                            <th class="py-2">Verification</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-rule)]">
                        @foreach($history as $row)
                            <tr data-history-version="{{ $row->version }}">
                                <td class="py-2.5 pr-4 font-bold">v{{ $row->version }}</td>
                                <td class="py-2.5 pr-4 font-mono">
                                    <a href="{{ route('stage2a.certificates.show', ['certificate' => $row->id]) }}" class="underline text-[var(--color-accent)]">{{ $row->number }}</a>
                                </td>
                                <td class="py-2.5 pr-4 font-semibold">{{ ucfirst($row->status->value) }}</td>
                                <td class="py-2.5 pr-4">{{ $row->is_current ? 'Yes' : 'No' }}</td>
                                <td class="py-2.5 pr-4">{{ $row->issued_at?->format('d M Y H:i') }}</td>
                                <td class="py-2.5 pr-4">{{ $row->reissue_reason ?? $row->revocation_reason ?? 'Initial issuance' }}</td>
                                <td class="py-2.5">
                                    <a href="{{ route('stage2a.verify', ['verificationToken' => $row->verification_token]) }}" target="_blank" class="underline text-[var(--color-accent)]">Verify Token</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-public-layout>
