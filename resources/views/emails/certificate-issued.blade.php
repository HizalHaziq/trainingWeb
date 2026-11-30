@component('emails.layout', ['subject' => 'Certificate Issued — ' . $certificate->number])
    <p>Dear {{ $recipientName }},</p>

    <p>Your certificate of completion has been issued.</p>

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
            <span class="info-label">Issued Date:</span>
            <span class="info-value">{{ $certificate->issued_at->format('d M Y') }}</span>
        </div>
        @if($certificate->expires_at)
            <div class="info-row">
                <span class="info-label">Valid Until:</span>
                <span class="info-value">{{ $certificate->expires_at->format('d M Y') }}</span>
            </div>
        @endif
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge badge-confirmed">Issued</span>
        </div>
    </div>

    <p>Use the links below to check the certificate record or download your PDF certificate:</p>

    <p style="text-align: center; margin: 25px 0;">
        <a href="{{ $downloadUrl }}" class="btn" style="margin-right: 10px;">Download PDF Certificate</a>
        <a href="{{ $verificationUrl }}" style="color: #805000; text-decoration: underline; font-size: 13px;">Verify Online</a>
    </p>

    <p>We wish you continued success in your professional career.</p>
@endcomponent

