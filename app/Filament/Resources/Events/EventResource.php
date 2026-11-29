<?php

namespace App\Filament\Resources\Events;

use App\Enums\ApprovalStatus;
use App\Filament\Actions\ReviewActions;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Models\Event;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Review';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $count = Event::query()->pending()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('location')->required()->maxLength(255),
            TextInput::make('capacity')->numeric()->minValue(1),
            DateTimePicker::make('starts_at')->required()->seconds(false),
            DateTimePicker::make('ends_at')->seconds(false)->after('starts_at'),
            RichEditor::make('description')->required()->columnSpanFull()
                ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'blockquote', 'undo', 'redo']),
            Select::make('status')->options(ApprovalStatus::class)->required(),
            Textarea::make('rejection_reason')->maxLength(1000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->wrap()->description(fn (Event $r) => $r->location),
                TextColumn::make('starts_at')->label('Starts')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Organiser')->searchable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('attendees_count')->counts('attendees')->label('RSVPs')->sortable(),
                TextColumn::make('created_at')->label('Submitted')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ApprovalStatus::class),
            ])
            ->recordActions([
                ...ReviewActions::recordActions(),
                Action::make('view')->icon(Heroicon::OutlinedEye)->url(fn (Event $r) => route('events.show', $r))->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([...ReviewActions::bulkActions(), DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }
}
