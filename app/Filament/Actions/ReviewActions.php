<?php

namespace App\Filament\Actions;

use App\Actions\NotifyMentions;
use App\Enums\ApprovalStatus;
use App\Models\Event;
use App\Models\JobPosting;
use App\Models\Question;
use App\Models\User;
use App\Notifications\ContentReviewed;
use App\Notifications\RegistrationReviewed;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Approve / reject actions shared by the review queues (members, questions, jobs, events).
 * Each decision notifies the author.
 */
class ReviewActions
{
    public static function approve(Model $record): void
    {
        if ($record instanceof User) {
            $record->approve();
            $record->notify(new RegistrationReviewed(approved: true));

            return;
        }

        /** @var Question|JobPosting|Event $record */
        $record->approve();
        $record->user?->notify(new ContentReviewed($record));

        // Mentions inside a question are only sent once it is public.
        if ($record instanceof Question) {
            app(NotifyMentions::class)($record);
        }
    }

    public static function reject(Model $record, ?string $reason): void
    {
        $record->reject($reason);

        if ($record instanceof User) {
            $record->notify(new RegistrationReviewed(approved: false, reason: $reason));

            return;
        }

        $record->user?->notify(new ContentReviewed($record));
    }

    /** @return array<int, Action> */
    public static function recordActions(): array
    {
        return [
            Action::make('approve')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Model $record) => $record->status !== ApprovalStatus::Approved)
                ->action(function (Model $record) {
                    self::approve($record);
                    Notification::make()->title('Approved')->success()->send();
                }),
            Action::make('reject')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (Model $record) => $record->status !== ApprovalStatus::Rejected)
                ->schema([
                    Textarea::make('reason')
                        ->label('Reason (sent to the member)')
                        ->maxLength(1000),
                ])
                ->action(function (Model $record, array $data) {
                    self::reject($record, $data['reason'] ?? null);
                    Notification::make()->title('Rejected')->warning()->send();
                }),
        ];
    }

    /** @return array<int, BulkAction> */
    public static function bulkActions(): array
    {
        return [
            BulkAction::make('approveSelected')
                ->label('Approve selected')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->requiresConfirmation()
                ->deselectRecordsAfterCompletion()
                ->action(function (Collection $records) {
                    $records->reject(fn (Model $r) => $r->status === ApprovalStatus::Approved)
                        ->each(fn (Model $r) => self::approve($r));
                    Notification::make()->title('Approved')->success()->send();
                }),
        ];
    }
}
