<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifySecondaryEmail extends Notification
{
    public function __construct(public readonly string $verificationUrl) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verify your secondary sign-in email')
            ->line('Confirm this email address to use it as an alternate HRMS sign-in and password-reset address.')
            ->action('Verify email address', $this->verificationUrl)
            ->line('This verification link expires in 24 hours.');
    }
}
