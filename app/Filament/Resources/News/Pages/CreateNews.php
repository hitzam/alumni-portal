<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Resources\News\NewsResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateNews extends CreateRecord
{
    protected static string $resource = NewsResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $news = new (static::getModel())($data);
        $news->user()->associate(auth()->user());
        $news->save();

        return $news;
    }
}
