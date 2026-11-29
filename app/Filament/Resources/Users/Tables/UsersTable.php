<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\ApprovalStatus;
use App\Enums\Role;
use App\Filament\Actions\ReviewActions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => '@'.$record->username),
                TextColumn::make('email')->searchable()->toggleable(),
                TextColumn::make('role')->badge()->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('graduation_year')->label('Class of')->sortable(),
                TextColumn::make('major')->searchable()->toggleable(),
                TextColumn::make('student_id')->label('NIM')->searchable()->toggleable(),
                IconColumn::make('email_verified_at')->label('Email verified')->boolean()->getStateUsing(fn ($record) => (bool) $record->email_verified_at),
                TextColumn::make('company')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('city')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Registered')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ApprovalStatus::class),
                SelectFilter::make('role')->options(Role::class),
            ])
            ->recordActions([
                ...ReviewActions::recordActions(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make(ReviewActions::bulkActions()),
            ]);
    }
}
