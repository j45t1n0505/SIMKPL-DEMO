<?php

namespace App\Filament\Resources\VesselMovements\Pages;

use App\Filament\Resources\VesselMovements\VesselMovementResource;
use App\Services\VesselMovementService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditVesselMovement extends EditRecord
{
    protected static string $resource = VesselMovementResource::class;

    protected static ?string $title = 'Ubah Pergerakan Kapal';

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(VesselMovementService::class)->update($record, $data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
