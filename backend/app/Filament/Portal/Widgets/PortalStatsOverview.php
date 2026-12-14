<?php

namespace App\Filament\Portal\Widgets;

use App\Models\Berth;
use App\Models\Port;
use App\Models\Vessel;
use App\Models\VesselDocument;
use App\Models\VesselMovement;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PortalStatsOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        return [
            Stat::make('Pelabuhan', (string) Port::query()->active()->count())
                ->description(Berth::query()->where('is_active', true)->count().' dermaga aktif')
                ->descriptionIcon('heroicon-m-map-pin')
                ->color('info'),
            Stat::make('Kapal Terdaftar', (string) Vessel::query()->active()->count())
                ->description('Armada yang terpantau di SIMKPL')
                ->descriptionIcon('heroicon-m-paper-airplane')
                ->color('success'),
            Stat::make('Pergerakan Hari Ini', (string) VesselMovement::query()->today()->count())
                ->description(
                    VesselMovement::query()->today()->arrivals()->count().' kedatangan • '.
                    VesselMovement::query()->today()->departures()->count().' keberangkatan',
                )
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('primary'),
            Stat::make('Dokumen Akan Berakhir', (string) VesselDocument::query()->expiringSoon()->count())
                ->description('Dalam 30 hari ke depan')
                ->descriptionIcon('heroicon-m-document-exclamation')
                ->color('warning'),
        ];
    }

    protected function getColumns(): int
    {
        return 4;
    }
}
