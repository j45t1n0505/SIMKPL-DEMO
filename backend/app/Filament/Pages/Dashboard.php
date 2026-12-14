<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\LiveTrafficTable;
use App\Filament\Widgets\MovementChartWidget;
use App\Filament\Widgets\MovementStatusChart;
use App\Filament\Widgets\StatsOverviewWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Command Center';

    protected static ?string $navigationLabel = 'Dashboard';

    public function getSubheading(): ?string
    {
        return 'Pemantauan lalu lintas kapal, persetujuan SPB, dan kesiapan dokumen pelayaran.';
    }

    /**
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [
            StatsOverviewWidget::class,
            MovementChartWidget::class,
            MovementStatusChart::class,
            LiveTrafficTable::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
