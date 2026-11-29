<?php

namespace App\Filament\Widgets;

use App\Enums\ApprovalStatus;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\JobPostings\JobPostingResource;
use App\Filament\Resources\Questions\QuestionResource;
use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Event;
use App\Models\JobPosting;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Dashboard: what is waiting for an admin. Nothing goes live until it is approved. */
class ReviewQueueStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Review queue';

    protected function getStats(): array
    {
        $pending = ['tableFilters' => ['status' => ['value' => ApprovalStatus::Pending->value]]];

        return [
            Stat::make('Registrations', User::query()->where('status', ApprovalStatus::Pending)->count())
                ->description('Members waiting for approval')
                ->color('warning')
                ->url(UserResource::getUrl('index', $pending)),
            Stat::make('Questions', Question::query()->pending()->count())
                ->description('Ask Alumni questions')
                ->url(QuestionResource::getUrl('index', $pending)),
            Stat::make('Jobs', JobPosting::query()->pending()->count())
                ->description('Job posts')
                ->url(JobPostingResource::getUrl('index', $pending)),
            Stat::make('Events', Event::query()->pending()->count())
                ->description('Alumni events')
                ->url(EventResource::getUrl('index', $pending)),
            Stat::make('Reports', Report::query()->open()->count())
                ->description('Flagged by members')
                ->color('danger')
                ->url(ReportResource::getUrl('index')),
        ];
    }
}
