<?php

namespace App\Filament\Resources\Vessels\Pages;

use App\Filament\Resources\Vessels\VesselResource;
use Filament\Resources\Pages\CreateRecord;

class CreateVessel extends CreateRecord
{
    protected static string $resource = VesselResource::class;

    protected static ?string $title = 'Tambah Kapal';

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
