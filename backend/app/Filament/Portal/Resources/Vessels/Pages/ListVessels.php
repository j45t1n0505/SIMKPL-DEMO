<?php

namespace App\Filament\Portal\Resources\Vessels\Pages;

use App\Filament\Portal\Resources\Vessels\VesselResource;
use App\Models\Vessel;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListVessels extends ListRecords
{
    protected static string $resource = VesselResource::class;

    protected static ?string $title = 'Kapal';

    public function getSubheading(): ?string
    {
        return 'Data armada kapal yang terdaftar beserta dokumen dan riwayat pergerakannya.';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')->badge(Vessel::query()->count()),
            'active' => Tab::make('Aktif')
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->badge(Vessel::query()->where('is_active', true)->count()),
            'inactive' => Tab::make('Nonaktif')
                ->icon('heroicon-o-pause-circle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->badge(Vessel::query()->where('is_active', false)->count()),
        ];
    }
}
