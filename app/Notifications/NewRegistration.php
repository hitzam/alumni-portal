<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells admins a new member is waiting for approval. */
class NewRegistration extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public User $member) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New registration waiting for approval')
            ->line("{$this->member->name} registered as {$this->member->roleLine()} ({$this->member->major}).")
            ->action('Review registrations', url('/admin/users?tableFilters[status][value]=pending'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => "{$this->member->name} registered and is waiting for approval.",
            'url' => url('/admin/users?tableFilters[status][value]=pending'),
        ];
    }
}
