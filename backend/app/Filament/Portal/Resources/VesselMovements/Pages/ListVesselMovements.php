<?php

namespace App\Filament\Portal\Resources\VesselMovements\Pages;

use App\Enums\MovementStatus;
use App\Filament\Portal\Resources\VesselMovements\VesselMovementResource;
use App\Models\VesselMovement;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListVesselMovements extends ListRecords
{
    protected static string $resource = VesselMovementResource::class;

    protected static ?string $title = 'Pergerakan Kapal';

    public function getSubheading(): ?string
    {
        return 'Pantau jadwal kedatangan, keberangkatan, dan status Surat Persetujuan Berlayar.';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')->badge(VesselMovement::query()->count()),
            'pending' => Tab::make('Menunggu SPB')
                ->icon('heroicon-o-clock')
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->pending())
                ->badge(VesselMovement::query()->pending()->count()),
            'approved' => Tab::make('Disetujui')
                ->icon('heroicon-o-check-badge')
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->approved())
                ->badge(VesselMovement::query()->approved()->count()),
            'today' => Tab::make('Hari Ini')
                ->icon('heroicon-o-calendar-days')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->today())
                ->badge(VesselMovement::query()->today()->count()),
            'completed' => Tab::make('Selesai')
                ->icon('heroicon-o-check-circle')
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', MovementStatus::Completed))
                ->badge(VesselMovement::query()->where('status', MovementStatus::Completed)->count()),
        ];
    }
}
