<?php

namespace App\Filament\Resources\Comments;

use App\Filament\Resources\Comments\Pages\EditComment;
use App\Filament\Resources\Comments\Pages\ListComments;
use App\Models\Comment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Answers and replies on Ask Alumni. They publish instantly; admins hide or delete as needed. */
class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Answers & replies';

    protected static ?string $modelLabel = 'answer';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')->required()->rows(6)->columnSpanFull(),
            Toggle::make('is_hidden')->label('Hidden from the portal'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('body')->html()->limit(120)->wrap()->searchable(),
                TextColumn::make('question.title')->label('Question')->limit(50),
                TextColumn::make('user.name')->label('Author')->searchable(),
                IconColumn::make('is_hidden')->label('Hidden')->boolean(),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_hidden')->label('Hidden'),
            ])
            ->recordActions([
                Action::make('toggleHidden')
                    ->label(fn (Comment $r) => $r->is_hidden ? 'Show' : 'Hide')
                    ->icon(fn (Comment $r) => $r->is_hidden ? Heroicon::OutlinedEye : Heroicon::OutlinedEyeSlash)
                    ->action(fn (Comment $r) => $r->forceFill(['is_hidden' => ! $r->is_hidden])->save()),
                Action::make('view')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Comment $r) => route('questions.show', $r->question_id).'#comment-'.$r->id)
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComments::route('/'),
            'edit' => EditComment::route('/{record}/edit'),
        ];
    }
}
