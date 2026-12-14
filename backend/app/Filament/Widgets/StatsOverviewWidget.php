<?php

namespace App\Filament\Widgets;

use App\Models\Berth;
use App\Models\Port;
use App\Models\Vessel;
use App\Models\VesselDocument;
use App\Models\VesselMovement;
use Filament\Widgets\StatsOverviewWidget as BaseStatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseStatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $trend = collect(range(6, 0))
            ->map(fn (int $daysAgo): int => VesselMovement::query()
                ->whereDate('created_at', now()->subDays($daysAgo)->toDateString())
                ->count())
            ->all();

        $todayArrivals = VesselMovement::query()->today()->arrivals()->count();
        $todayDepartures = VesselMovement::query()->today()->departures()->count();
        $pending = VesselMovement::query()->pending()->count();
        $approvedThisMonth = VesselMovement::query()->approved()->thisMonth()->count();
        $expiringDocuments = VesselDocument::query()->expiringSoon()->count();

        return [
            Stat::make('Pelabuhan Aktif', (string) Port::query()->active()->count())
                ->description(Berth::query()->where('is_active', true)->count().' dermaga beroperasi')
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('info'),
            Stat::make('Kapal Terdaftar', (string) Vessel::query()->active()->count())
                ->description('Armada aktif di seluruh pelabuhan')
                ->descriptionIcon('heroicon-m-paper-airplane')
                ->color('success'),
            Stat::make('Pergerakan Hari Ini', (string) VesselMovement::query()->today()->count())
                ->description("{$todayArrivals} kedatangan • {$todayDepartures} keberangkatan")
                ->descriptionIcon('heroicon-m-arrow-path')
                ->chart($trend)
                ->chartColor('info')
                ->color('info'),
            Stat::make('SPB Menunggu', (string) $pending)
                ->description($approvedThisMonth.' disetujui bulan ini')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pending > 0 ? 'warning' : 'success'),
            Stat::make('Dokumen Akan Berakhir', (string) $expiringDocuments)
                ->description('Dalam 30 hari ke depan')
                ->descriptionIcon('heroicon-m-document-exclamation')
                ->color($expiringDocuments > 0 ? 'danger' : 'success'),
        ];
    }

    protected function getColumns(): int
    {
        return 5;
    }
}
