<?php

namespace App\Filament\Resources\JobPostings;

use App\Enums\ApprovalStatus;
use App\Enums\EmploymentType;
use App\Filament\Actions\ReviewActions;
use App\Filament\Resources\JobPostings\Pages\EditJobPosting;
use App\Filament\Resources\JobPostings\Pages\ListJobPostings;
use App\Models\JobPosting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class JobPostingResource extends Resource
{
    protected static ?string $model = JobPosting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Review';

    protected static ?string $navigationLabel = 'Jobs';

    protected static ?string $modelLabel = 'job post';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $count = JobPosting::query()->pending()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->required()->maxLength(255),
            TextInput::make('company')->required()->maxLength(150),
            TextInput::make('location')->required()->maxLength(150),
            Select::make('employment_type')->options(EmploymentType::class)->required(),
            TextInput::make('apply_url')->url()->maxLength(255),
            TextInput::make('apply_email')->email()->maxLength(255),
            DatePicker::make('deadline')->required(),
            RichEditor::make('description')->required()->columnSpanFull()
                ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'undo', 'redo']),
            Select::make('status')->options(ApprovalStatus::class)->required(),
            Textarea::make('rejection_reason')->maxLength(1000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->wrap()->description(fn (JobPosting $r) => $r->company.' · '.$r->location),
                TextColumn::make('employment_type')->label('Type')->badge(),
                TextColumn::make('user.name')->label('Posted by')->searchable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('deadline')->date('d M Y')->sortable()
                    ->color(fn (JobPosting $r) => $r->isExpired() ? 'danger' : null)
                    ->description(fn (JobPosting $r) => $r->isExpired() ? 'Expired' : null),
                TextColumn::make('created_at')->label('Submitted')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ApprovalStatus::class),
                TernaryFilter::make('open')
                    ->label('Deadline')
                    ->trueLabel('Open')
                    ->falseLabel('Expired')
                    ->queries(
                        true: fn (Builder $q) => $q->open(),
                        false: fn (Builder $q) => $q->whereDate('deadline', '<', today()),
                    ),
            ])
            ->recordActions([
                ...ReviewActions::recordActions(),
                Action::make('view')->icon(Heroicon::OutlinedEye)->url(fn (JobPosting $r) => route('jobs.show', $r))->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([...ReviewActions::bulkActions(), DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobPostings::route('/'),
            'edit' => EditJobPosting::route('/{record}/edit'),
        ];
    }
}
