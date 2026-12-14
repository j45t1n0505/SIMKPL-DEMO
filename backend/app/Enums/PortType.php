<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PortType: string implements HasLabel
{
    case PublicPort = 'pelabuhan_umum';
    case SpecialPort = 'pelabuhan_khusus';
    case Terminal = 'terminal_khusus';
    case PeoplePort = 'pelabuhan_rakyat';
    case FerryPort = 'pelabuhan_penyeberangan';

    public function getLabel(): string
    {
        return match ($this) {
            self::PublicPort => 'Pelabuhan Umum',
            self::SpecialPort => 'Pelabuhan Khusus',
            self::Terminal => 'Terminal Khusus',
            self::PeoplePort => 'Pelabuhan Rakyat',
            self::FerryPort => 'Pelabuhan Penyeberangan',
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
