<?php

namespace App\Filament\Resources\Vessels\Pages;

use App\Filament\Resources\Vessels\VesselResource;
use App\Models\Vessel;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListVessels extends ListRecords
{
    protected static string $resource = VesselResource::class;

    protected static ?string $title = 'Daftar Kapal';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Kapal')->icon('heroicon-o-plus'),
        ];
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
