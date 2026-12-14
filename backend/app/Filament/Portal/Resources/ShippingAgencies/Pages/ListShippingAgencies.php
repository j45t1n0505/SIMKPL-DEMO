<?php

namespace App\Filament\Portal\Resources\ShippingAgencies\Pages;

use App\Filament\Portal\Resources\ShippingAgencies\ShippingAgencyResource;
use App\Models\ShippingAgency;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListShippingAgencies extends ListRecords
{
    protected static string $resource = ShippingAgencyResource::class;

    protected static ?string $title = 'Agen Pelayaran';

    public function getSubheading(): ?string
    {
        return 'Perusahaan agen pelayaran yang melayani kapal di pelabuhan.';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')->badge(ShippingAgency::query()->count()),
            'active' => Tab::make('Aktif')
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->badge(ShippingAgency::query()->where('is_active', true)->count()),
            'inactive' => Tab::make('Nonaktif')
                ->icon('heroicon-o-pause-circle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->badge(ShippingAgency::query()->where('is_active', false)->count()),
        ];
    }
}
