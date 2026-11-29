<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a member whether their registration was approved or rejected. */
class RegistrationReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public bool $approved, public ?string $reason = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->greeting("Hi {$notifiable->name},");

        if ($this->approved) {
            return $mail->subject('Your account is approved')
                ->line('An admin has approved your account. You now have full access to the portal.')
                ->action('Open the portal', route('home'));
        }

        return $mail->subject('Your registration was not approved')
            ->line('An admin could not verify your registration.')
            ->when($this->reason, fn (MailMessage $m) => $m->line('Reason: '.$this->reason))
            ->line('If you think this is a mistake, reply to this email.');
    }
}
