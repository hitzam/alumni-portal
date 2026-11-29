<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->hidden(fn () => $this->record->is(auth()->user())),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['privacy'] = UserForm::privacyFrom($this->data['public_fields'] ?? []);

        if (($data['status'] ?? null) === 'approved' && ! $this->record->approved_at) {
            $this->record->approved_at = now();
        }

        return $data;
    }
}
