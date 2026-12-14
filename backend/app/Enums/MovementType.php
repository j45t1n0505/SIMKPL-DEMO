<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum MovementType: string implements HasColor, HasIcon, HasLabel
{
    case Arrival = 'arrival';
    case Departure = 'departure';

    public function getLabel(): string
    {
        return match ($this) {
            self::Arrival => 'Kedatangan',
            self::Departure => 'Keberangkatan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Arrival => 'success',
            self::Departure => 'info',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Arrival => 'heroicon-o-arrow-down-tray',
            self::Departure => 'heroicon-o-arrow-up-tray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->getLabel()])
            ->all();
    }
}
