<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\JobPosting;
use App\Models\Question;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** In-app notice to the author when an admin approves or rejects their post. */
class ContentReviewed extends Notification
{
    use Queueable;

    public function __construct(public Question|JobPosting|Event $item) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        [$kind, $url] = match (true) {
            $this->item instanceof Question => ['question', route('questions.show', $this->item)],
            $this->item instanceof JobPosting => ['job post', route('jobs.show', $this->item)],
            $this->item instanceof Event => ['event', route('events.show', $this->item)],
        };

        $verb = $this->item->isApproved() ? 'was approved and is now live' : 'was not approved';

        return [
            'message' => "Your {$kind} “{$this->item->title}” {$verb}."
                .($this->item->rejection_reason ? ' Reason: '.$this->item->rejection_reason : ''),
            'url' => $url,
        ];
    }
}
