<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Certificate;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Common\Version;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CertificatePdfService
{
    /**
     * Generate PDF binary content for the given Certificate.
     */
    public static function generatePdf(Certificate $certificate): string
    {
        $certificate->loadMissing([
            'registrationParticipant.participant.company',
            'session.training',
            'session.instructor',
            'training',
            'participant',
            'completionRecord',
        ]);

        $snapshot = $certificate->snapshot ?? [];
        $participantName = $snapshot['participant_name'] ?? $certificate->participant?->full_name ?? 'Participant Name';
        $trainingTitle = $snapshot['training_title'] ?? $certificate->training?->title ?? 'Professional Training Course';
        $companyName = $snapshot['company_name'] ?? '';
        $sessionDates = $snapshot['session_dates'] ?? ($certificate->session ? sprintf('%s to %s', $certificate->session->starts_at->format('d M Y'), $certificate->session->ends_at->format('d M Y')) : now()->format('d M Y'));
        $durationHours = round(($snapshot['session_duration_minutes'] ?? $certificate->training?->duration_minutes ?? 480) / 60, 1);
        $durationLabel = $durationHours > 0 ? "({$durationHours} CPD / Training Hours)" : '';
        $issuedDate = $certificate->issued_at ? $certificate->issued_at->format('d F Y') : now()->format('d F Y');
        $expiresDate = $certificate->expires_at ? $certificate->expires_at->format('d F Y') : null;
        $instructorName = $snapshot['instructor_name'] ?? $certificate->session?->instructor?->name ?? 'Lead Trainer';
        $instructorTitle = $snapshot['instructor_title'] ?? $certificate->session?->instructor?->title ?? 'Course Instructor';
        $signatoryName = $snapshot['signatory_name'] ?? $certificate->training?->signatory_name ?? config('app.name');
        $signatoryTitle = $snapshot['signatory_title'] ?? $certificate->training?->signatory_title ?? 'Director of Certification';
        $certHeading = $snapshot['certificate_heading'] ?? $certificate->training?->certificate_heading ?? 'CERTIFICATE OF COMPLETION';
        $certNumber = $certificate->number;
        $verificationUrl = route('certificates.verify', ['verificationToken' => $certificate->verification_token]);

        // Dimensions: Landscape A4 (841.89 pt x 595.28 pt)
        $w = 841.89;
        $h = 595.28;

        // Generate QR code vector matrix
        $qrOptions = new QROptions([
            'version' => Version::AUTO,
            'eccLevel' => EccLevel::M,
        ]);
        $qrCode = new QRCode($qrOptions);
        $matrix = $qrCode->getQRMatrix($verificationUrl);
        $matrixSize = $matrix->getSize();

        // Build PDF graphics stream
        $s = "q\n";

        // 1. Soft Warm Parchment Background
        $s .= "0.985 0.988 0.990 rg 0 0 {$w} {$h} re f\n";

        // 2. Outer Dual Borders with Modern Brand Teal & Gold
        // Outer dark teal border
        $s .= '0.08 0.38 0.40 RG 8 w 24 24 '.($w - 48).' '.($h - 48)." re S\n";
        // Fine inner gold hairline border
        $s .= '0.78 0.65 0.35 RG 1.5 w 34 34 '.($w - 68).' '.($h - 68)." re S\n";
        // Accent corner brackets
        $cornerSize = 25;
        // Top-left
        $s .= '0.08 0.38 0.40 RG 3 w 42 '.($h - 42).' m '.(42 + $cornerSize).' '.($h - 42)." l S\n";
        $s .= '42 '.($h - 42).' m 42 '.($h - 42 - $cornerSize)." l S\n";
        // Top-right
        $s .= '0.08 0.38 0.40 RG 3 w '.($w - 42).' '.($h - 42).' m '.($w - 42 - $cornerSize).' '.($h - 42)." l S\n";
        $s .= ''.($w - 42).' '.($h - 42).' m '.($w - 42).' '.($h - 42 - $cornerSize)." l S\n";
        // Bottom-left
        $s .= '0.08 0.38 0.40 RG 3 w 42 42 m '.(42 + $cornerSize)." 42 l S\n";
        $s .= '42 42 m 42 '.(42 + $cornerSize)." l S\n";
        // Bottom-right
        $s .= '0.08 0.38 0.40 RG 3 w '.($w - 42).' 42 m '.($w - 42 - $cornerSize)." 42 l S\n";
        $s .= ''.($w - 42).' 42 m '.($w - 42).' '.(42 + $cornerSize)." l S\n";

        // 3. Organization Header & Logo Icon Emblem
        // Draw decorative crest / badge at top center
        $s .= '0.08 0.38 0.40 rg '.($w / 2 - 14).' '.($h - 95)." 28 28 re f\n";
        $s .= '0.78 0.65 0.35 RG 1.5 w '.($w / 2 - 18).' '.($h - 99)." 36 36 re S\n";

        // Brand Sub-heading
        $orgName = strtoupper(config('app.name'));
        $s .= self::drawCenteredText($orgName, $w / 2, $h - 120, '/F2', 11, [0.45, 0.50, 0.55]);

        // Certificate Heading
        $s .= self::drawCenteredText(strtoupper($certHeading), $w / 2, $h - 155, '/F2', 26, [0.08, 0.38, 0.40]);

        // Gold decorative rule under heading
        $s .= '0.78 0.65 0.35 RG 1.5 w '.($w / 2 - 90).' '.($h - 170).' m '.($w / 2 + 90).' '.($h - 170)." l S\n";
        $s .= '0.78 0.65 0.35 rg '.($w / 2 - 4).' '.($h - 173)." 8 6 re f\n";

        // "This is to certify that"
        $s .= self::drawCenteredText('THIS IS PROUDLY PRESENTED TO', $w / 2, $h - 202, '/F1', 11, [0.40, 0.45, 0.50]);

        // Participant Full Name
        $s .= self::drawCenteredText($participantName, $w / 2, $h - 245, '/F2', 28, [0.10, 0.12, 0.15]);

        // Underline for participant name
        $nameLineWidth = min(560, max(280, strlen($participantName) * 14));
        $s .= '0.85 0.88 0.90 RG 1 w '.($w / 2 - $nameLineWidth / 2).' '.($h - 256).' m '.($w / 2 + $nameLineWidth / 2).' '.($h - 256)." l S\n";

        // Company Affiliation (if present)
        $currentY = $h - 280;
        if (! empty($companyName)) {
            $s .= self::drawCenteredText("Representing: {$companyName}", $w / 2, $currentY, '/F3', 12, [0.35, 0.40, 0.45]);
            $currentY -= 24;
        }

        // Completion statement
        $s .= self::drawCenteredText('for successfully completing the training programme', $w / 2, $currentY, '/F1', 12, [0.35, 0.40, 0.45]);
        $currentY -= 32;

        // Course Title
        $s .= self::drawCenteredText($trainingTitle, $w / 2, $currentY, '/F2', 20, [0.08, 0.38, 0.40]);
        $currentY -= 24;

        // Session Dates & Duration
        $dateAndDuration = "Conducted from {$sessionDates} {$durationLabel}";
        $s .= self::drawCenteredText($dateAndDuration, $w / 2, $currentY, '/F1', 11, [0.45, 0.50, 0.55]);

        // 4. Bottom Row: Signatures & QR Code Section
        // Left Signature: Instructor
        $leftSigX = 140;
        $sigY = 125;
        $s .= '0.75 0.78 0.80 RG 1 w '.($leftSigX - 70)." {$sigY} m ".($leftSigX + 70)." {$sigY} l S\n";
        $s .= self::drawCenteredText($instructorName, $leftSigX, $sigY - 16, '/F2', 11, [0.15, 0.18, 0.20]);
        $s .= self::drawCenteredText($instructorTitle, $leftSigX, $sigY - 30, '/F1', 9, [0.45, 0.50, 0.55]);

        // Right Signature: Authorized Official
        $rightSigX = $w - 140;
        $s .= '0.75 0.78 0.80 RG 1 w '.($rightSigX - 70)." {$sigY} m ".($rightSigX + 70)." {$sigY} l S\n";
        $s .= self::drawCenteredText($signatoryName, $rightSigX, $sigY - 16, '/F2', 11, [0.15, 0.18, 0.20]);
        $s .= self::drawCenteredText($signatoryTitle, $rightSigX, $sigY - 30, '/F1', 9, [0.45, 0.50, 0.55]);

        // Center: Vector QR Code
        $qrPixelSize = 74; // point size of QR code
        $qrX = ($w / 2) - ($qrPixelSize / 2);
        $qrY = 95;
        $moduleSize = $qrPixelSize / $matrixSize;

        // QR Code Background Border Box
        $s .= '1 1 1 rg '.($qrX - 5).' '.($qrY - 5).' '.($qrPixelSize + 10).' '.($qrPixelSize + 10)." re f\n";
        $s .= '0.85 0.88 0.90 RG 0.75 w '.($qrX - 5).' '.($qrY - 5).' '.($qrPixelSize + 10).' '.($qrPixelSize + 10)." re S\n";

        // Draw crisp vector QR code modules
        $s .= "0.08 0.25 0.28 rg\n";
        for ($row = 0; $row < $matrixSize; $row++) {
            for ($col = 0; $col < $matrixSize; $col++) {
                if ($matrix->check($col, $row)) {
                    $modX = $qrX + ($col * $moduleSize);
                    $modY = $qrY + (($matrixSize - 1 - $row) * $moduleSize);
                    $s .= sprintf('%.2f %.2f %.2f %.2f re f%s', $modX, $modY, $moduleSize, $moduleSize, "\n");
                }
            }
        }

        // QR text label below
        $s .= self::drawCenteredText('Scan to Verify Authenticity', $w / 2, $qrY - 18, '/F1', 8, [0.45, 0.50, 0.55]);

        // 5. Footer Metadata Row
        $footerY = 48;
        // Left: Certificate Number
        $s .= self::drawText("Certificate ID: {$certNumber}", 55, $footerY, '/F2', 9, [0.25, 0.30, 0.35]);
        // Center: Issue Date & Expiry
        $dateText = "Issued: {$issuedDate}".($expiresDate ? " | Valid Until: {$expiresDate}" : ' | Lifetime Validity');
        $s .= self::drawCenteredText($dateText, $w / 2, $footerY, '/F1', 9, [0.45, 0.50, 0.55]);
        // Right: Security Status
        $securityText = 'Verify with the QR code';
        $s .= self::drawRightAlignedText($securityText, $w - 55, $footerY, '/F2', 9, [0.08, 0.38, 0.40]);

        // 6. Watermarks / Revocation / Expiration Stamps
        if ($certificate->isRevoked()) {
            $revDate = $certificate->revoked_at ? $certificate->revoked_at->format('d M Y') : now()->format('d M Y');
            $reason = $certificate->revocation_reason ? "REASON: {$certificate->revocation_reason}" : 'OFFICIALLY REVOKED';
            $s .= "q\n";
            $s .= '1 0 0 RG 4 w 150 180 '.($w - 300)." 220 re S\n";
            $s .= '1 0.95 0.95 rg 150 180 '.($w - 300)." 220 re f\n";
            $s .= self::drawCenteredText('*** REVOKED CERTIFICATE ***', $w / 2, 320, '/F2', 30, [0.85, 0.10, 0.10]);
            $s .= self::drawCenteredText("Revoked on {$revDate}", $w / 2, 275, '/F2', 16, [0.85, 0.10, 0.10]);
            $s .= self::drawCenteredText($reason, $w / 2, 230, '/F1', 12, [0.65, 0.10, 0.10]);
            $s .= "Q\n";
        } elseif ($certificate->isExpired()) {
            $expDate = $certificate->expires_at ? $certificate->expires_at->format('d M Y') : now()->format('d M Y');
            $s .= "q\n";
            $s .= '0.90 0.60 0.10 RG 3 w 180 200 '.($w - 360)." 180 re S\n";
            $s .= '1 0.98 0.92 rg 180 200 '.($w - 360)." 180 re f\n";
            $s .= self::drawCenteredText('*** EXPIRED CERTIFICATE ***', $w / 2, 310, '/F2', 26, [0.80, 0.45, 0.05]);
            $s .= self::drawCenteredText("This certification expired on {$expDate}", $w / 2, 260, '/F2', 14, [0.80, 0.45, 0.05]);
            $s .= self::drawCenteredText('Please contact administrator for recertification / renewal.', $w / 2, 225, '/F1', 11, [0.55, 0.35, 0.10]);
            $s .= "Q\n";
        }

        $s .= "Q\n";

        // Package into standard PDF 1.4 syntax
        return self::packagePdf($s, $w, $h, [
            'Title' => "Certificate of Completion - {$participantName}",
            'Subject' => $trainingTitle,
            'Author' => config('app.name'),
            'Keywords' => "Certificate, {$certNumber}, Training, Completion",
            'Creator' => config('app.name'),
        ]);
    }

    /**
     * Generate and save PDF file to secure private storage.
     */
    public static function generateAndSave(Certificate $certificate): string
    {
        $artifact = self::storePdf($certificate);
        try {
            $certificate->updateQuietly([
                'file_path' => $artifact['path'],
                'snapshot' => array_merge($certificate->snapshot ?? [], [
                    'pdf_sha256' => $artifact['sha256'],
                    'pdf_bytes' => $artifact['bytes'],
                ]),
            ]);
        } catch (Throwable $exception) {
            self::discardUncommittedPdf($artifact);
            throw $exception;
        }

        return $artifact['path'];
    }

    /** @return array{path: string, sha256: string, bytes: int} */
    public static function storePdf(Certificate $certificate): array
    {
        $number = $certificate->number;
        if (! preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,79}\z/', $number)) {
            throw new BookingException('The certificate number cannot be used as a PDF filename.');
        }

        $directory = $certificate->isRevoked() ? 'certificates/revoked' : 'certificates';
        $path = "{$directory}/{$number}.pdf";
        $temporary = $directory.'/.'.bin2hex(random_bytes(16)).'.tmp';
        $disk = Storage::disk('local');
        $published = false;
        $staged = null;
        $destination = null;

        try {
            if (! $disk->getAdapter() instanceof LocalFilesystemAdapter) {
                throw new BookingException('Certificate storage must support atomic local publication.');
            }
            if ($disk->exists($path)) {
                throw new BookingException('A certificate PDF already exists at its destination. The original file was preserved.');
            }

            $pdf = self::generatePdf($certificate);
            $sha256 = hash('sha256', $pdf);
            $bytes = strlen($pdf);
            $staged = $disk->path($temporary);
            $destination = $disk->path($path);

            if (! str_starts_with($pdf, '%PDF-') || ! str_ends_with(rtrim($pdf), '%%EOF')
                || $disk->put($temporary, $pdf, ['visibility' => 'private']) !== true) {
                throw new BookingException('The certificate PDF could not be written completely.');
            }
            if (! is_file($staged) || filesize($staged) !== $bytes || hash_file('sha256', $staged) !== $sha256
                || ! self::syncPath($staged)) {
                throw new BookingException('The staged certificate PDF failed its integrity check.');
            }

            if (! @link($staged, $destination)) {
                throw new BookingException('The certificate PDF could not be published without overwriting an existing file.');
            }
            $published = true;

            if (! self::syncPath(dirname($destination)) || hash_file('sha256', $destination) !== $sha256) {
                throw new BookingException('The published certificate PDF failed its durability check.');
            }

            return ['path' => $path, 'sha256' => $sha256, 'bytes' => $bytes];
        } catch (Throwable $exception) {
            if ($published && is_file($destination) && fileinode($destination) === fileinode($staged)) {
                @unlink($destination);
            }

            throw $exception instanceof BookingException
                ? $exception
                : new BookingException('The certificate PDF could not be written safely.', previous: $exception);
        } finally {
            if ($staged !== null && is_file($staged)) {
                @unlink($staged);
            }
        }
    }

    /**
     * Store a validated, manually uploaded certificate PDF atomically in private storage without overwriting.
     *
     * @return array{path: string, sha256: string, bytes: int}
     *
     * @throws BookingException
     */
    public static function storeUploadedPdf(Certificate $certificate, string $sourceFilePath): array
    {
        $number = $certificate->number;
        if (! preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,79}\z/', $number)) {
            throw new BookingException('The certificate number cannot be used as a PDF filename.');
        }

        if (! is_file($sourceFilePath) || ! is_readable($sourceFilePath)) {
            throw new BookingException('The uploaded certificate PDF file could not be read.');
        }

        $directory = 'certificates/manual';
        $path = "{$directory}/{$number}.pdf";
        $temporary = $directory.'/.'.bin2hex(random_bytes(16)).'.tmp';
        $disk = Storage::disk('local');
        $published = false;
        $staged = null;
        $destination = null;

        try {
            if (! $disk->getAdapter() instanceof LocalFilesystemAdapter) {
                throw new BookingException('Certificate storage must support atomic local publication.');
            }
            if ($disk->exists($path)) {
                throw new BookingException('A certificate PDF already exists at its destination. Existing certificate files cannot be overwritten.');
            }

            $pdf = file_get_contents($sourceFilePath);
            if ($pdf === false || ! str_starts_with($pdf, '%PDF-') || ! str_ends_with(rtrim($pdf), '%%EOF')) {
                throw new BookingException('The uploaded file is not a valid PDF document.');
            }

            $sha256 = hash('sha256', $pdf);
            $bytes = strlen($pdf);
            $staged = $disk->path($temporary);
            $destination = $disk->path($path);

            if ($disk->put($temporary, $pdf, ['visibility' => 'private']) !== true) {
                throw new BookingException('The uploaded certificate PDF could not be staged safely.');
            }

            if (! is_file($staged) || filesize($staged) !== $bytes || hash_file('sha256', $staged) !== $sha256
                || ! self::syncPath($staged)) {
                throw new BookingException('The staged uploaded certificate PDF failed its integrity check.');
            }

            if (! @link($staged, $destination)) {
                throw new BookingException('The uploaded certificate PDF could not be published without overwriting an existing file.');
            }
            $published = true;

            if (! self::syncPath(dirname($destination)) || hash_file('sha256', $destination) !== $sha256) {
                throw new BookingException('The published uploaded certificate PDF failed its durability check.');
            }

            return ['path' => $path, 'sha256' => $sha256, 'bytes' => $bytes];
        } catch (Throwable $exception) {
            if ($published && is_file($destination) && fileinode($destination) === fileinode($staged)) {
                @unlink($destination);
            }

            throw $exception instanceof BookingException
                ? $exception
                : new BookingException('The uploaded certificate PDF could not be stored safely.', previous: $exception);
        } finally {
            if ($staged !== null && is_file($staged)) {
                @unlink($staged);
            }
        }
    }

    /** @param array{path: string, sha256: string, bytes: int} $artifact */
    public static function discardUncommittedPdf(array $artifact): void
    {
        try {
            if (Certificate::where('file_path', $artifact['path'])
                ->orWhere('snapshot->revoked_pdf_path', $artifact['path'])->exists()) {
                return;
            }

            $path = Storage::disk('local')->path($artifact['path']);
            if (is_file($path) && hash_file('sha256', $path) === $artifact['sha256']) {
                @unlink($path);
            }
        } catch (Throwable) {
            // Retain the artifact whenever the database cannot confirm that it is unreferenced.
        }
    }

    private static function syncPath(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            return @fsync($handle);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Download or stream the certificate PDF securely.
     */
    public static function download(Certificate $certificate): StreamedResponse
    {
        $snapshot = $certificate->snapshot ?? [];
        $revokedPdf = $certificate->isRevoked() ? ($snapshot['revoked_pdf_path'] ?? null) : null;
        $path = $revokedPdf ?? $certificate->file_path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);
        $sha256 = $revokedPdf ? ($snapshot['revoked_pdf_sha256'] ?? null) : ($certificate->file_sha256 ?? $snapshot['pdf_sha256'] ?? null);
        if ($sha256 !== null) {
            abort_unless(hash_file('sha256', $disk->path($path)) === $sha256, 404);
        }

        $certificate->recordDownload();

        return $disk->download(
            $path,
            "Certificate-{$certificate->number}.pdf",
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    /**
     * Assemble native PDF document structure with xref table.
     */
    private static function packagePdf(string $stream, float $width, float $height, array $info = []): string
    {
        $streamLen = strlen($stream);

        $objects = [];
        // Object 1: Catalog
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        // Object 2: Pages
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        // Object 3: Page
        $objects[3] = sprintf(
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R /F3 7 0 R >> >> >>',
            $width,
            $height
        );
        // Object 4: Stream Content
        $objects[4] = "<< /Length {$streamLen} >>\nstream\n".$stream.'endstream';
        // Object 5: Font Helvetica
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        // Object 6: Font Helvetica-Bold
        $objects[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        // Object 7: Font Times-Italic
        $objects[7] = '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>';
        // Object 8: Info
        $escapedTitle = self::escapePdfString($info['Title'] ?? 'Certificate');
        $escapedCreator = self::escapePdfString($info['Creator'] ?? config('app.name'));
        $escapedAuthor = self::escapePdfString($info['Author'] ?? config('app.name'));
        $escapedSubject = self::escapePdfString($info['Subject'] ?? '');
        $dateStr = 'D:'.date('YmdHis');
        $objects[8] = "<< /Title ({$escapedTitle}) /Author ({$escapedAuthor}) /Subject ({$escapedSubject}) /Creator ({$escapedCreator}) /CreationDate ({$dateStr}) >>";

        $pdf = "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n";
        $offsets = [];

        foreach ($objects as $num => $objContent) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$objContent}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjects = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjects}\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjects} /Root 1 0 R /Info 8 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private static function drawText(string $text, float $x, float $y, string $font, float $size, array $rgb): string
    {
        $escaped = self::escapePdfString($text);
        [$r, $g, $b] = $rgb;

        return sprintf("%.3f %.3f %.3f rg BT %s %.1f Tf %.2f %.2f Td (%s) Tj ET\n", $r, $g, $b, $font, $size, $x, $y, $escaped);
    }

    private static function drawCenteredText(string $text, float $centerX, float $y, string $font, float $size, array $rgb): string
    {
        $charWidth = ($font === '/F2' ? 0.60 : ($font === '/F3' ? 0.48 : 0.52)) * $size;
        $approxWidth = strlen($text) * $charWidth;
        $x = max(40, $centerX - ($approxWidth / 2));

        return self::drawText($text, $x, $y, $font, $size, $rgb);
    }

    private static function drawRightAlignedText(string $text, float $rightX, float $y, string $font, float $size, array $rgb): string
    {
        $charWidth = ($font === '/F2' ? 0.60 : 0.52) * $size;
        $approxWidth = strlen($text) * $charWidth;
        $x = $rightX - $approxWidth;

        return self::drawText($text, $x, $y, $font, $size, $rgb);
    }

    private static function escapePdfString(string $text): string
    {
        // Convert to ASCII-safe printable characters
        $clean = mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
        $clean = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);

        return $clean;
    }
}
