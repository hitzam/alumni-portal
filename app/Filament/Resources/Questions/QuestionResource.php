<?php

namespace App\Filament\Resources\Questions;

use App\Enums\ApprovalStatus;
use App\Filament\Actions\ReviewActions;
use App\Filament\Resources\Questions\Pages\EditQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Models\Question;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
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

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Review';

    protected static ?string $navigationLabel = 'Ask Alumni questions';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationBadge(): ?string
    {
        $count = Question::query()->pending()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->required()->maxLength(200)->columnSpanFull(),
            Textarea::make('body')->required()->rows(8)->columnSpanFull()
                ->helperText('Plain text or simple HTML. It is sanitised when saved.'),
            CheckboxList::make('tags')->options(array_combine(Question::TAGS, Question::TAGS))->columns(3)->columnSpanFull(),
            Select::make('status')->options(ApprovalStatus::class)->required(),
            Textarea::make('rejection_reason')->maxLength(1000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->wrap()->description(fn (Question $r) => implode(', ', $r->tags ?? [])),
                TextColumn::make('user.name')->label('Asked by')->searchable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('answers_count')->counts('answers')->label('Answers')->sortable(),
                TextColumn::make('created_at')->label('Submitted')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ApprovalStatus::class),
            ])
            ->recordActions([
                ...ReviewActions::recordActions(),
                Action::make('view')->icon(Heroicon::OutlinedEye)->url(fn (Question $r) => route('questions.show', $r))->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([...ReviewActions::bulkActions(), DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestions::route('/'),
            'edit' => EditQuestion::route('/{record}/edit'),
        ];
    }
}
