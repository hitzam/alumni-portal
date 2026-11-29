<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Question;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Sent when someone writes @username in a question, answer or reply.
 * Queued: the scheduler drains the queue every minute on shared hosting.
 */
class MentionedInComment extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Question|Comment $source) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    protected function question(): Question
    {
        return $this->source instanceof Question ? $this->source : $this->source->question;
    }

    protected function url(): string
    {
        $url = route('questions.show', $this->question());

        return $this->source instanceof Comment ? $url.'#comment-'.$this->source->id : $url;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $author = $this->source->user->name;

        return (new MailMessage)
            ->subject("{$author} mentioned you on Ask Alumni")
            ->greeting("Hi {$notifiable->name},")
            ->line("{$author} mentioned you in “{$this->question()->title}”:")
            ->line('“'.Str::limit(strip_tags($this->source->body), 240).'”')
            ->action('View the discussion', $this->url());
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => '@'.$this->source->user->username.' mentioned you in “'.$this->question()->title.'”',
            'url' => $this->url(),
        ];
    }
}
