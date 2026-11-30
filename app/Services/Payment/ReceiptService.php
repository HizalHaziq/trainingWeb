<?php

namespace App\Services\Payment;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\Receipt;
use App\Support\SimplePdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReceiptService
{
    public static function generateReceipt(Payment $payment): Receipt
    {
        $payment->loadMissing(['registration.session.training', 'registration.session.venue', 'registration.user', 'registration.company']);

        if ($payment->receipt) {
            return $payment->receipt;
        }
        if ($payment->status !== PaymentStatus::Succeeded) {
            throw new PaymentException('Receipts are available only after verified payment.');
        }
        if ($payment->provider === 'stripe' && ($payment->environment !== 'test' || ! $payment->payment_intent_id
            || $payment->paid_amount_cents !== $payment->amount_cents
            || ($payment->metadata['received_currency'] ?? null) !== $payment->currency)) {
            throw new PaymentException('A matching verified Stripe test payment is required before receipt generation.');
        }

        $reg = $payment->registration;
        $session = $reg?->session;
        $training = $session?->training;

        $prefix = (string) config('payment.receipts.prefix', 'RCP-');
        $datePart = now()->format('Ymd');
        $randomPart = Str::upper(Str::random(5));
        $receiptNumber = $prefix.$datePart.'-'.$randomPart;

        $isSandbox = $payment->isSandbox();
        $totalCents = $payment->amount_cents;

        // Calculate optional tax breakdown
        $isSst = (bool) config('payment.tax.sst_registered', false);
        $sstRate = (float) config('payment.tax.sst_rate_percent', 0.0);

        if ($isSst && $sstRate > 0) {
            $taxCents = (int) round($totalCents * ($sstRate / (100 + $sstRate)));
            $subtotalCents = $totalCents - $taxCents;
        } else {
            $taxCents = 0;
            $subtotalCents = $totalCents;
        }

        // Render PDF
        $pdf = new SimplePdf;

        if ($isSandbox) {
            $pdf->addWatermark((string) config('payment.receipts.watermark_sandbox', 'TEST RECEIPT — NOT VALID FOR PAYMENT'));
        }

        // Header Teal Accent Banner
        $pdf->addRect(40, 785, 515, 6, '0.06 0.46 0.43', null);

        // Company Details (Left)
        $companyName = (string) config('payment.receipts.company_name');
        $companyReg = (string) config('payment.receipts.company_reg_no');
        $companyAddr = (string) config('payment.receipts.company_address');
        $companyContact = implode(' · ', array_filter([config('payment.receipts.company_phone'), config('payment.receipts.company_email')]));

        $pdf->addText(40, 760, $companyName, 15, true, '0.06 0.46 0.43');
        if ($companyReg !== '') {
            $pdf->addText(40, 745, 'Company Reg: '.$companyReg, 8, false, '0.3 0.35 0.4');
        }
        $pdf->addText(40, 733, $companyAddr, 8, false, '0.3 0.35 0.4');
        $pdf->addText(40, 721, $companyContact, 8, false, '0.3 0.35 0.4');

        // Document Title (Right)
        $pdf->addRightAlignedText(555, 760, $isSandbox ? 'TEST RECEIPT' : 'PAYMENT RECEIPT', 16, true, '0.1 0.15 0.2');
        $pdf->addRightAlignedText(555, 745, 'Receipt #: '.$receiptNumber, 9, true, '0.06 0.46 0.43');
        $pdf->addRightAlignedText(555, 733, 'Date: '.($payment->paid_at ?? now())->timezone(config('training.display_timezone', 'Asia/Kuala_Lumpur'))->format('d M Y, H:i').' MYT', 8, false, '0.3 0.35 0.4');
        $pdf->addRightAlignedText(555, 721, 'Status: SETTLED / PAID', 8, true, '0.05 0.5 0.25');

        // Divider
        $pdf->addLine(40, 705, 555, 705, '0.85 0.88 0.9');

        // Metadata 2-Column Info Card
        $pdf->addRect(40, 625, 515, 70, '0.97 0.98 0.98', '0.88 0.9 0.92');

        // Billed To (Left column)
        $customerName = $reg?->registrationParticipants->first()?->participant?->full_name ?? $reg?->user?->name ?? 'Participant';
        $customerEmail = $reg?->user?->email ?? '';
        $companyNameCustomer = $reg?->companyDisplayName();

        $pdf->addText(55, 678, 'BILLED TO:', 8, true, '0.4 0.45 0.5');
        $pdf->addText(55, 663, $customerName, 10, true, '0.1 0.15 0.2');
        $pdf->addText(55, 650, $customerEmail, 8, false, '0.3 0.35 0.4');
        if ($companyNameCustomer) {
            $pdf->addText(55, 638, 'Company: '.$companyNameCustomer, 8, false, '0.3 0.35 0.4');
        }

        // Payment Info (Right column)
        $method = $payment->payment_method ? ucfirst($payment->payment_method) : ucfirst($payment->provider);
        $gatewayRef = $payment->provider_transaction_id ?? $payment->provider_bill_id ?? $payment->reference;

        $pdf->addText(330, 678, 'PAYMENT INFORMATION:', 8, true, '0.4 0.45 0.5');
        $pdf->addText(330, 663, 'Reg Reference: '.($reg?->reference ?? '—'), 9, true, '0.1 0.15 0.2');
        $pdf->addText(330, 650, 'Payment Method: '.$method, 8, false, '0.3 0.35 0.4');
        $pdf->addText(330, 638, 'Transaction Ref: '.mb_substr($gatewayRef, 0, 70), 6.5, false, '0.3 0.35 0.4');

        // Table Header
        $pdf->addRect(40, 580, 515, 24, '0.94 0.96 0.96', null);
        $pdf->addText(50, 588, 'DESCRIPTION', 8, true, '0.2 0.25 0.3');
        $pdf->addText(340, 588, 'SESSION SCHEDULE', 8, true, '0.2 0.25 0.3');
        $pdf->addRightAlignedText(455, 588, 'QTY', 8, true, '0.2 0.25 0.3');
        $pdf->addRightAlignedText(545, 588, 'AMOUNT (MYR)', 8, true, '0.2 0.25 0.3');

        // Line Item Row
        $trainingTitle = $training?->title ?? 'Training Programme Registration';
        $sessionDate = $session?->starts_at?->timezone(config('training.display_timezone', 'Asia/Kuala_Lumpur'))->format('d M Y') ?? '—';
        $seatCount = $reg ? max($reg->seat_count, $reg->registrationParticipants()->count()) : 1;

        $pdf->addText(50, 555, mb_substr($trainingTitle, 0, 48), 9, true, '0.1 0.15 0.2');
        $pdf->addText(50, 542, 'Professional Occupational Training & Certification', 8, false, '0.4 0.45 0.5');
        $pdf->addText(340, 555, $sessionDate, 8, false, '0.2 0.25 0.3');
        $pdf->addText(340, 542, mb_substr($session?->venue?->name ?? 'Confirmed Venue', 0, 24), 8, false, '0.4 0.45 0.5');
        $pdf->addRightAlignedText(455, 555, (string) $seatCount, 9, false, '0.1 0.15 0.2');
        $pdf->addRightAlignedText(545, 555, number_format($totalCents / 100, 2), 9, true, '0.1 0.15 0.2');

        $pdf->addLine(40, 530, 555, 530, '0.88 0.9 0.92');

        // Summary Block (Right Aligned)
        $pdf->addText(350, 500, 'Subtotal:', 9, false, '0.3 0.35 0.4');
        $pdf->addRightAlignedText(545, 500, 'MYR '.number_format($subtotalCents / 100, 2), 9, false, '0.1 0.15 0.2');

        if ($taxCents > 0) {
            $pdf->addText(350, 484, sprintf('SST (%.1f%%):', $sstRate), 9, false, '0.3 0.35 0.4');
            $pdf->addRightAlignedText(545, 484, 'MYR '.number_format($taxCents / 100, 2), 9, false, '0.1 0.15 0.2');
        }

        $pdf->addLine(350, 470, 555, 470, '0.8 0.85 0.88');
        $pdf->addText(350, 452, 'Total Paid:', 11, true, '0.06 0.46 0.43');
        $pdf->addRightAlignedText(545, 452, 'MYR '.number_format($totalCents / 100, 2), 11, true, '0.06 0.46 0.43');
        $pdf->addLine(350, 442, 555, 442, '0.06 0.46 0.43', 1.5);

        // Security & Verification Notice
        $pdf->addRect(40, 360, 515, 60, '0.98 0.98 0.99', '0.9 0.92 0.94');
        $pdf->addText(55, 402, 'IMPORTANT COMPLIANCE NOTICE:', 8, true, '0.3 0.35 0.4');
        $pdf->addText(55, 390, 'Generated by '.config('app.name').'.', 7.5, false, '0.35 0.4 0.45');
        if ($isSandbox) {
            $pdf->addText(55, 378, 'TEST TRANSACTION: Sandbox simulated transaction for development and staging verification only.', 7.5, true, '0.7 0.2 0.1');
        } else {
            $pdf->addText(55, 378, 'Official receipt issued under standard accounting practice. Not a validated LHDN e-Invoice.', 7.5, false, '0.35 0.4 0.45');
        }
        if ($companyContact !== '') {
            $pdf->addText(55, 366, 'Payment enquiries: '.$companyContact, 7.5, false, '0.4 0.45 0.5');
        }

        // Sign-off / Signature footer

        // Write to storage
        $pdfBytes = $pdf->output();
        $filePath = 'receipts/'.$receiptNumber.'.pdf';
        $disk = Storage::disk('local');
        if (! $disk->put($filePath, $pdfBytes, ['visibility' => 'private'])) {
            throw new PaymentException('The payment receipt could not be saved. Retry reconciliation.');
        }
        if ($disk->size($filePath) !== strlen($pdfBytes)) {
            $disk->delete($filePath);
            throw new PaymentException('The payment receipt was incomplete. Retry reconciliation.');
        }

        return Receipt::create([
            'payment_id' => $payment->id,
            'registration_id' => $reg?->id,
            'number' => $receiptNumber,
            'file_path' => $filePath,
            'is_sandbox' => $isSandbox,
            'subtotal_cents' => $subtotalCents,
            'tax_cents' => $taxCents,
            'total_cents' => $totalCents,
            'issued_at' => now(),
            'metadata' => [
                'sst_rate' => $sstRate,
                'is_sst' => $isSst,
                'gateway' => $payment->provider,
                'transaction_id' => $payment->provider_transaction_id,
            ],
        ]);
    }

    public static function getStoragePath(Receipt $receipt): string
    {
        if (! preg_match('/\Areceipts\/[A-Za-z0-9_-]+\.pdf\z/', $receipt->file_path)) {
            throw new PaymentException('The receipt file path is invalid.');
        }

        return Storage::disk('local')->path($receipt->file_path);
    }
}
