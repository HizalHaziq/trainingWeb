<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CertificateVerificationController extends Controller
{
    /**
     * Public QR and URL Certificate Verification endpoint.
     * Enforces strict data-privacy protections:
     * - Name is masked (e.g. A**** D***** b** R****).
     * - NRIC / identification number is never exposed.
     * - Phone and raw email are never exposed.
     */
    public function verify(Request $request, string $verificationToken): View
    {
        $certificate = Certificate::query()
            ->with([
                'training.category',
                'session.venue',
                'session.instructor',
                'participant.company',
                'approvedBy',
                'revokedBy',
            ])
            ->where('verification_token', $verificationToken)
            ->first();

        if (! $certificate) {
            return view('public.certificate-verify-not-found', [
                'token' => $verificationToken,
            ]);
        }

        $snapshot = $certificate->snapshot ?? [];
        $rawName = $snapshot['participant_name'] ?? $certificate->participant?->full_name ?? 'Participant';
        $maskedName = self::maskFullName($rawName);

        $trainingTitle = $snapshot['training_title'] ?? $certificate->training?->title ?? 'Training Program';
        $companyName = $snapshot['company_name'] ?? null;
        $sessionDates = $snapshot['session_dates'] ?? ($certificate->session ? sprintf('%s – %s', $certificate->session->starts_at->format('d M Y'), $certificate->session->ends_at->format('d M Y')) : null);
        $durationHours = round(($snapshot['session_duration_minutes'] ?? $certificate->training?->duration_minutes ?? 0) / 60, 1);

        $status = 'valid';
        if ($certificate->isRevoked()) {
            $status = 'revoked';
        } elseif ($certificate->isExpired()) {
            $status = 'expired';
        }

        return view('public.certificate-verify', [
            'certificate' => $certificate,
            'status' => $status,
            'maskedName' => $maskedName,
            'trainingTitle' => $trainingTitle,
            'companyName' => $companyName,
            'sessionDates' => $sessionDates,
            'durationHours' => $durationHours,
            'issuedDate' => $certificate->issued_at?->format('d F Y'),
            'expiresDate' => $certificate->expires_at?->format('d F Y'),
            'revokedDate' => $certificate->revoked_at?->format('d F Y'),
            'revocationReason' => $certificate->revocation_reason,
            'signatoryName' => $snapshot['signatory_name'] ?? $certificate->training?->signatory_name ?? config('app.name'),
            'signatoryTitle' => $snapshot['signatory_title'] ?? $certificate->training?->signatory_title ?? 'Director of Certification',
            'instructorName' => $snapshot['instructor_name'] ?? $certificate->session?->instructor?->name ?? 'Lead Trainer',
        ]);
    }

    /**
     * Privacy-safe full name masking.
     * Example: "Ahmad Danial bin Razak" => "A**** D***** b** R****"
     */
    public static function maskFullName(string $name): string
    {
        $words = preg_split('/\s+/', trim($name));
        $maskedWords = [];

        foreach ($words as $word) {
            $len = mb_strlen($word);
            if ($len <= 2) {
                $maskedWords[] = mb_substr($word, 0, 1).'*';
            } else {
                $first = mb_substr($word, 0, 1);
                $maskedWords[] = $first.str_repeat('*', max(1, $len - 1));
            }
        }

        return implode(' ', $maskedWords);
    }
}
