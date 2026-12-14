<?php

namespace App\Filament\Portal\Resources\Ports\Pages;

use App\Filament\Portal\Resources\Berths\BerthResource;
use App\Filament\Portal\Resources\Ports\PortResource;
use App\Models\Port;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewPort extends ViewRecord
{
    protected static string $resource = PortResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('berths')
                ->label('Lihat Dermaga')
                ->icon('heroicon-o-rectangle-stack')
                ->color('info')
                ->url(fn (Port $record): string => BerthResource::getUrl('index', [
                    'tableFilters' => ['port_id' => ['value' => $record->id]],
                ])),
        ];
    }
}
