<?php

namespace App\Filament\Resources\VesselMovements\Pages;

use App\Filament\Resources\VesselMovements\VesselMovementResource;
use App\Services\VesselMovementService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateVesselMovement extends CreateRecord
{
    protected static string $resource = VesselMovementResource::class;

    protected static ?string $title = 'Catat Pergerakan Kapal';

    protected function handleRecordCreation(array $data): Model
    {
        return app(VesselMovementService::class)->create($data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
