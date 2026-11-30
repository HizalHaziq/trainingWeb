<x-emails.layout :subject="$individual ? 'Sign in to My Training' : 'Access Your Training Certificates — Secure Link'">
    <p>Hello,</p>

    @if($individual)
        <p>Use this link to sign in to My Training with <strong>{{ $email }}</strong>.</p>
        <a href="{{ $verificationUrl }}" class="btn">Open My Training</a>
    @else
        <p>You requested a secure link to view issued training certificates for <strong>{{ $email }}</strong>.</p>

        <p>Use the link below to verify your email and view your certificates.</p>

        <a href="{{ $verificationUrl }}" class="btn">View My Certificates</a>
    @endif

    <p style="font-size: 13px; color: #64748b; margin-top: 24px;">
        This is a single-use verification link that will expire in {{ $lifetimeMinutes }} minutes.<br>
        If you did not request this link, no action is required and you may safely disregard this email.
    </p>
</x-emails.layout>

