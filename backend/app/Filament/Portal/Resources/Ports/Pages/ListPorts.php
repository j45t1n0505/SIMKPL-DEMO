<?php

namespace App\Filament\Portal\Resources\Ports\Pages;

use App\Filament\Portal\Resources\Ports\PortResource;
use App\Models\Port;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPorts extends ListRecords
{
    protected static string $resource = PortResource::class;

    protected static ?string $title = 'Pelabuhan';

    public function getSubheading(): ?string
    {
        return 'Daftar pelabuhan yang terdaftar pada sistem informasi maritim.';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')->badge(Port::query()->count()),
            'active' => Tab::make('Aktif')
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->badge(Port::query()->where('is_active', true)->count()),
            'inactive' => Tab::make('Nonaktif')
                ->icon('heroicon-o-pause-circle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->badge(Port::query()->where('is_active', false)->count()),
        ];
    }
}
