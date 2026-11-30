<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class StripePaymentReviewNotification extends Notification
{
    public function __construct(public int $paymentId, public string $paymentReference) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['format' => 'filament', 'title' => 'Stripe test payment needs review', 'status' => 'warning',
            'body' => 'Payment '.$this->paymentReference.' requires finance review. No live money was charged.',
            'payment_id' => $this->paymentId, 'payment_reference' => $this->paymentReference, 'duration' => 'persistent', 'actions' => []];
    }
}
