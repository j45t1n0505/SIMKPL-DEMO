<?php

namespace App\Filament\Resources\ShippingAgencies\Pages;

use App\Filament\Resources\ShippingAgencies\ShippingAgencyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShippingAgency extends CreateRecord
{
    protected static string $resource = ShippingAgencyResource::class;

    protected static ?string $title = 'Tambah Agen Pelayaran';

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
