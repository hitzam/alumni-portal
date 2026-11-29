<?php

namespace App\Filament\Resources\Reports;

use App\Enums\ReportStatus;
use App\Filament\Resources\Reports\Pages\ListReports;
use App\Models\Comment;
use App\Models\Event;
use App\Models\JobPosting;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

/** Content flagged by members. "Take down" hides a comment or rejects a post / member. */
class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = 'Review';

    public static function getNavigationBadge(): ?string
    {
        $count = Report::query()->open()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function contentUrl(Report $report): ?string
    {
        $item = $report->reportable;

        return match (true) {
            $item instanceof Question => route('questions.show', $item),
            $item instanceof Comment => route('questions.show', $item->question_id).'#comment-'.$item->id,
            $item instanceof JobPosting => route('jobs.show', $item),
            $item instanceof Event => route('events.show', $item),
            $item instanceof User => route('members.show', $item),
            default => null,
        };
    }

    public static function takeDown(Report $report): void
    {
        $item = $report->reportable;
        $reason = 'Removed after a member report ('.(Report::REASONS[$report->reason] ?? $report->reason).').';

        match (true) {
            $item instanceof Comment => $item->forceFill(['is_hidden' => true])->save(),
            $item instanceof User => $item->reject($reason),
            $item === null => null,
            default => $item->reject($reason),
        };

        // Close every open report about the same item.
        Report::query()->open()
            ->where('reportable_type', $report->reportable_type)
            ->where('reportable_id', $report->reportable_id)
            ->get()
            ->each(fn (Report $r) => $r->close(ReportStatus::Resolved, auth()->user()));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['reportable', 'user']))
            ->columns([
                TextColumn::make('subject')
                    ->label('Reported content')
                    ->getStateUsing(fn (Report $r) => $r->subjectLabel())
                    ->wrap()
                    ->description(fn (Report $r) => $r->details)
                    ->url(fn (Report $r) => self::contentUrl($r), shouldOpenInNewTab: true),
                TextColumn::make('reason')->formatStateUsing(fn (string $state) => Report::REASONS[$state] ?? $state)->badge()->color('gray'),
                TextColumn::make('user.name')->label('Reported by'),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('created_at')->label('When')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ReportStatus::class)->default(ReportStatus::Open->value),
            ])
            ->recordActions([
                Action::make('takeDown')
                    ->label('Take down')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Comments are hidden; questions, jobs and events are rejected; members are rejected and lose access.')
                    ->visible(fn (Report $r) => $r->status === ReportStatus::Open && $r->reportable !== null)
                    ->action(function (Report $r) {
                        self::takeDown($r);
                        Notification::make()->title('Content taken down')->success()->send();
                    }),
                Action::make('dismiss')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('gray')
                    ->visible(fn (Report $r) => $r->status === ReportStatus::Open)
                    ->action(fn (Report $r) => $r->close(ReportStatus::Dismissed, auth()->user())),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('dismissSelected')
                        ->label('Dismiss selected')
                        ->icon(Heroicon::OutlinedCheck)
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => $records
                            ->filter(fn (Report $r) => $r->status === ReportStatus::Open)
                            ->each(fn (Report $r) => $r->close(ReportStatus::Dismissed, auth()->user()))),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReports::route('/'),
        ];
    }
}
