<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Role: string implements HasColor, HasLabel
{
    case Student = 'student';
    case Alumni = 'alumni';
    case Admin = 'admin';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Student => 'info',
            self::Alumni => 'primary',
            self::Admin => 'gray',
        };
    }
}
