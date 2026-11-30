<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Notifications\Notification;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected function getFailureNotification(string $status): ?Notification
    {
        return $this->getSentNotification($status);
    }

    protected function getSentNotification(string $status): ?Notification
    {
        $isLocalDelivery = in_array(config('mail.default'), ['array', 'log'], true);

        return Notification::make()->success()
            ->title($isLocalDelivery ? 'Password reset request recorded' : 'Check your email')
            ->body($isLocalDelivery
                ? 'External email delivery is unavailable in this environment. Contact an administrator for help accessing your account.'
                : 'If this address belongs to an eligible staff account, we will send password reset instructions.');
    }
}
