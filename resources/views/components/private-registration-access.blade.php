@props(['reference', 'code', 'allowPrint' => false])

<section data-private-registration-access x-data="privateRegistrationAccess" aria-labelledby="private-access-title"
    class="mt-6 rounded-[var(--radius-card)] border border-[var(--color-rule)] border-t-[3px] border-t-[var(--miros-gold)] bg-[var(--color-surface)] p-5 sm:p-7">
    <h2 id="private-access-title" class="text-xl font-bold text-[var(--color-ink)]">Save your private access details</h2>
    <p class="mt-2 text-[var(--color-muted)]">Save both values in a secure place. This code is shown once and expires after one year. The Training Secretariat must verify your identity to replace a lost or expired code.</p>
    <dl class="mt-4 grid gap-3">
        <div>
            <dt class="text-sm font-semibold text-[var(--color-muted)]">Registration reference</dt>
            <dd x-ref="reference" class="break-all font-semibold tabular-nums">{{ $reference }}</dd>
        </div>
        <div>
            <dt class="text-sm font-semibold text-[var(--color-muted)]">Private access code</dt>
            <dd x-ref="code" data-private-access-code class="select-all break-all font-mono font-semibold">{{ $code }}</dd>
        </div>
    </dl>
    <div class="mt-5 flex flex-wrap gap-3 print:hidden">
        <button type="button" class="btn-primary" x-on:click="copy()">Copy Access Details</button>
        @if($allowPrint)
            <button type="button" class="btn-secondary" x-on:click="window.print()">Print access details</button>
        @endif
    </div>
    <p class="mt-3 text-sm text-[var(--color-muted)]">Keep printed or copied details private. Anyone with both values can view this booking’s status.</p>
    <p role="status" x-text="message" class="mt-2 font-semibold text-[var(--color-ink)] print:hidden"></p>
</section>
