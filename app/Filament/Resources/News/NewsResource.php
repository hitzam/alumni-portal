<?php

namespace App\Filament\Resources\News;

use App\Filament\Resources\News\Pages\CreateNews;
use App\Filament\Resources\News\Pages\EditNews;
use App\Filament\Resources\News\Pages\ListNews;
use App\Models\News;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class NewsResource extends Resource
{
    protected static ?string $model = News::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $modelLabel = 'news article';

    protected static ?string $pluralModelLabel = 'news';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('slug')
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->alphaDash()
                ->helperText('Leave empty to generate it from the title.'),
            DateTimePicker::make('published_at')
                ->label('Publish at')
                ->seconds(false)
                ->helperText('Empty = draft. A future date schedules the article.'),
            Textarea::make('excerpt')->maxLength(500)->rows(2)->columnSpanFull(),
            FileUpload::make('cover_image')
                ->image()
                ->disk('uploads')
                ->directory('news')
                ->visibility('public')
                ->maxSize(2048)
                ->imageEditor()
                ->columnSpanFull(),
            RichEditor::make('body')
                ->required()
                ->columnSpanFull()
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'strike', 'link'],
                    ['h2', 'h3', 'blockquote', 'bulletList', 'orderedList', 'horizontalRule'],
                    ['undo', 'redo'],
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->wrap(),
                IconColumn::make('is_published')
                    ->label('Live')
                    ->boolean()
                    ->getStateUsing(fn (News $r) => $r->published_at && $r->published_at->isPast()),
                TextColumn::make('published_at')->dateTime('d M Y H:i')->sortable()->placeholder('Draft'),
                TextColumn::make('user.name')->label('Author'),
            ])
            ->recordActions([
                Action::make('view')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (News $r) => route('news.show', $r))
                    ->openUrlInNewTab()
                    ->visible(fn (News $r) => $r->published_at && $r->published_at->isPast()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNews::route('/'),
            'create' => CreateNews::route('/create'),
            'edit' => EditNews::route('/{record}/edit'),
        ];
    }
}
