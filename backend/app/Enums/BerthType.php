<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BerthType: string implements HasLabel
{
    case Pier = 'dermaga';
    case Mooring = 'tambatan';
    case Jetty = 'jetty';
    case Terminal = 'terminal';
    case Anchorage = 'area_labuh';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pier => 'Dermaga',
            self::Mooring => 'Tambatan',
            self::Jetty => 'Jetty',
            self::Terminal => 'Terminal',
            self::Anchorage => 'Area Labuh',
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
