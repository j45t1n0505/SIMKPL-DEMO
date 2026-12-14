<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum VesselType: string implements HasLabel
{
    case Passenger = 'kapal_penumpang';
    case Cargo = 'kapal_kargo';
    case Tanker = 'kapal_tanker';
    case Container = 'kapal_petakemas';
    case TugBoat = 'kapal_tug_boat';
    case Ferry = 'kapal_feri';
    case Cruise = 'kapal_pesiar';
    case Fishing = 'kapal_ikan';
    case Other = 'lainnya';

    public function getLabel(): string
    {
        return match ($this) {
            self::Passenger => 'Kapal Penumpang',
            self::Cargo => 'Kapal Kargo',
            self::Tanker => 'Kapal Tanker',
            self::Container => 'Kapal Petakemas',
            self::TugBoat => 'Kapal Tunda',
            self::Ferry => 'Kapal Feri',
            self::Cruise => 'Kapal Pesiar',
            self::Fishing => 'Kapal Ikan',
            self::Other => 'Lainnya',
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
