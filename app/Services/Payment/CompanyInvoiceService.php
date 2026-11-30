<?php

namespace App\Services\Payment;

use App\Exceptions\BookingException;
use App\Models\CompanyInvoice;
use App\Models\Payment;
use App\Models\Registration;
use App\Support\SimplePdf;
use Illuminate\Support\Str;

class CompanyInvoiceService
{
    public static function issue(Registration $registration): CompanyInvoice
    {
        $registration->loadMissing('session.training');
        $fees = $registration->registrationParticipants()->pluck('fee_cents');
        $unitCents = (int) $fees->first();
        if ($fees->count() !== $registration->seat_count || $fees->unique()->count() !== 1
            || $unitCents * $registration->seat_count !== $registration->total_cents) {
            throw new BookingException('The booking amount no longer matches the approved roster.');
        }

        return $registration->companyInvoice()->firstOrCreate([], [
            'number' => 'INV-'.Str::upper((string) Str::ulid()),
            'status' => $registration->total_cents === 0 ? 'no_payment_due' : 'issued',
            'quantity' => $registration->seat_count,
            'unit_cents' => $unitCents,
            'total_cents' => $registration->total_cents,
            'currency' => $registration->currency,
            'billing_snapshot' => $registration->company_snapshot,
            'training_title' => $registration->session->training->title,
            'session_starts_at' => $registration->session->starts_at,
            'issued_at' => now(),
        ]);
    }

    public static function void(Registration $registration): void
    {
        if ($registration->requiresCompanyApproval()) {
            $registration->companyInvoice()->whereIn('status', ['issued', 'no_payment_due'])->update(['status' => 'void']);
        }
    }

    public static function markPaid(CompanyInvoice $invoice, Payment $payment): void
    {
        $invoice->update(['status' => 'paid', 'payment_id' => $payment->id, 'paid_at' => $payment->paid_at]);
    }

    public static function pdf(CompanyInvoice $invoice): string
    {
        $invoice->loadMissing(['registration', 'payment']);
        $timezone = config('training.display_timezone');
        $billing = $invoice->billing_snapshot;
        $pdf = new SimplePdf;
        $pdf->addText(45, 780, config('payment.receipts.company_name'), 17, true);
        $pdf->addText(45, 745, 'Training invoice', 20, true);
        $pdf->addText(45, 720, $invoice->number.' / '.$invoice->registration->reference, 10);
        $pdf->addText(45, 701, 'Issued '.$invoice->issued_at->timezone($timezone)->format('d M Y'), 10);
        $pdf->addLine(45, 680, 550, 680);
        $pdf->addText(45, 658, 'Bill to', 11, true);
        $line = 638;
        foreach (['name', 'registration_number', 'contact_person', 'billing_email', 'billing_address'] as $key) {
            foreach (explode("\n", wordwrap((string) ($billing[$key] ?? ''), 86, "\n", true)) as $part) {
                $pdf->addText(45, $line, $part, 10);
                $line -= 15;
            }
        }
        $line = min($line - 15, 525);
        foreach (explode("\n", wordwrap($invoice->training_title, 75, "\n", true)) as $title) {
            $pdf->addText(45, $line, $title, 12, true);
            $line -= 17;
        }
        $pdf->addText(45, $line - 5, $invoice->session_starts_at->timezone($timezone)->format('d M Y, H:i').' MYT', 10);
        $pdf->addText(45, $line - 35, $invoice->quantity.' participant(s) × '.$invoice->currency.' '.number_format($invoice->unit_cents / 100, 2), 11);
        $pdf->addRightAlignedText(550, $line - 35, $invoice->currency.' '.number_format($invoice->total_cents / 100, 2), 13, true);
        $status = str($invoice->status)->replace('_', ' ')->headline();
        $pdf->addText(45, $line - 60, 'Status: '.$status, 10);
        if ($invoice->payment?->provider_transaction_id) {
            $pdf->addText(45, $line - 78, 'Stripe reference: '.$invoice->payment->provider_transaction_id, 9);
        }
        if ($invoice->payment?->isSandbox()) {
            $pdf->addWatermark('STRIPE TEST PAYMENT');
        }

        return $pdf->output();
    }
}
