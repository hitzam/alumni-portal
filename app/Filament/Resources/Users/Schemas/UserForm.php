<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\ApprovalStatus;
use App\Enums\Role;
use App\Models\User;
use App\Support\Html;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('username')
                            ->required()
                            ->regex('/^'.Html::USERNAME_PATTERN.'$/')
                            ->unique(ignoreRecord: true)
                            ->prefix('@'),
                        TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation) => $operation === 'create')
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->helperText(fn (string $operation) => $operation === 'edit' ? 'Leave empty to keep the current password.' : null),
                        Select::make('role')->options(Role::class)->required()->default(Role::Student->value),
                        Select::make('status')
                            ->options(ApprovalStatus::class)
                            ->required()
                            ->default(ApprovalStatus::Pending->value)
                            ->helperText('Use the Approve / Reject buttons to also email the member.'),
                        Textarea::make('rejection_reason')->columnSpanFull()->maxLength(1000),
                    ]),
                Section::make('Profile')
                    ->columns(2)
                    ->schema([
                        TextInput::make('student_id')->label('Student ID (NIM)')->maxLength(30),
                        TextInput::make('graduation_year')->numeric()->minValue(1980)->maxValue(now()->year + 7),
                        TextInput::make('major')->maxLength(100),
                        TextInput::make('company')->maxLength(150),
                        TextInput::make('position')->maxLength(150),
                        TextInput::make('city')->maxLength(100),
                        TextInput::make('phone')->tel()->maxLength(30),
                        TextInput::make('linkedin_url')->url()->maxLength(255),
                        Textarea::make('bio')->columnSpanFull()->maxLength(2000),
                        Toggle::make('open_to_mentoring'),
                        CheckboxList::make('public_fields')
                            ->label('Public fields')
                            ->options(collect(User::PRIVACY_DEFAULTS)->keys()->mapWithKeys(fn ($f) => [$f => Str::headline($f)])->all())
                            ->columns(3)
                            ->columnSpanFull()
                            ->afterStateHydrated(function (CheckboxList $component, ?User $record) {
                                $privacy = $record?->privacy ?? User::PRIVACY_DEFAULTS;
                                $component->state(array_keys(array_filter($privacy)));
                            })
                            ->dehydrated(false),
                    ]),
            ]);
    }

    /** Turn the "public fields" checkboxes back into the privacy map. */
    public static function privacyFrom(array $publicFields): array
    {
        return collect(User::PRIVACY_DEFAULTS)
            ->map(fn ($default, $field) => in_array($field, $publicFields, true))
            ->all();
    }
}
