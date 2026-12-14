<?php

namespace App\Filament\Resources\ShippingAgencies\Pages;

use App\Filament\Resources\ShippingAgencies\ShippingAgencyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShippingAgencies extends ListRecords
{
    protected static string $resource = ShippingAgencyResource::class;

    protected static ?string $title = 'Daftar Agen Pelayaran';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Agen')->icon('heroicon-o-plus'),
        ];
    }
}
