<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConfirmEmailChange extends Notification
{
    use Queueable;

    public function __construct(public string $verificationUrl) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your CDO Staff Portal email change')
            ->greeting('Confirm your new email address')
            ->line('A request was made to change the email address on your CDO Staff Portal account.')
            ->action('Confirm email address', $this->verificationUrl)
            ->line('This link expires in 60 minutes. Your current email stays active until you confirm the change.')
            ->line('If you did not request this change, you can ignore this message.');
    }
}
