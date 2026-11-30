@component('emails.layout', ['subject' => 'Certificate Revocation Notice — ' . $certificate->number])
    <p>Dear {{ $recipientName }},</p>

    <p>This notice concerns certificate number <strong>{{ $certificate->number }}</strong>.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Certificate Number:</span>
            <span class="info-value font-mono">{{ $certificate->number }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Program:</span>
            <span class="info-value">{{ $certificate->snapshot['training_title'] ?? $certificate->training->title }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge" style="background-color: #fee2e2; color: #991b1b;">Revoked</span>
        </div>
        <div class="info-row">
            <span class="info-label">Reason:</span>
            <span class="info-value">{{ $reason ?? 'Administrative decision' }}</span>
        </div>
    </div>

    <p>Please contact the training administration team if you believe this notice was sent in error.</p>
@endcomponent

