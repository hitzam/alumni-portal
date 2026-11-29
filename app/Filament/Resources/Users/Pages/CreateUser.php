<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $data['privacy'] = UserForm::privacyFrom($this->data['public_fields'] ?? []);

        $user = new (static::getModel())($data);
        // Accounts created by an admin are trusted.
        $user->forceFill([
            'status' => $data['status'] ?? 'approved',
            'approved_at' => ($data['status'] ?? null) === 'approved' ? now() : null,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
