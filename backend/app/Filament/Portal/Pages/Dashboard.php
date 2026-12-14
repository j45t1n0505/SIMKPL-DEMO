<?php

namespace App\Filament\Portal\Pages;

use App\Filament\Portal\Widgets\PortalLiveTrafficTable;
use App\Filament\Portal\Widgets\PortalMovementChart;
use App\Filament\Portal\Widgets\PortalStatsOverview;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Maritime Portal';

    protected static ?string $navigationLabel = 'Ringkasan';

    public function getSubheading(): ?string
    {
        return 'Informasi pergerakan kapal, pelabuhan, dan dokumen pelayaran — akses baca-saja.';
    }

    /**
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [
            PortalStatsOverview::class,
            PortalMovementChart::class,
            PortalLiveTrafficTable::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
