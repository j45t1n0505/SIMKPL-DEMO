<?php

namespace App\Filament\Portal\Resources\Berths\Pages;

use App\Filament\Portal\Resources\Berths\BerthResource;
use App\Models\Berth;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBerths extends ListRecords
{
    protected static string $resource = BerthResource::class;

    protected static ?string $title = 'Dermaga';

    public function getSubheading(): ?string
    {
        return 'Fasilitas tambat kapal beserta spesifikasi teknisnya.';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')->badge(Berth::query()->count()),
            'active' => Tab::make('Aktif')
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true))
                ->badge(Berth::query()->where('is_active', true)->count()),
            'inactive' => Tab::make('Nonaktif')
                ->icon('heroicon-o-pause-circle')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false))
                ->badge(Berth::query()->where('is_active', false)->count()),
        ];
    }
}
