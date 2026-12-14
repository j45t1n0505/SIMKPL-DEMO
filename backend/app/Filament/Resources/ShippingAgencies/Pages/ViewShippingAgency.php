<?php

namespace App\Filament\Resources\ShippingAgencies\Pages;

use App\Filament\Resources\ShippingAgencies\ShippingAgencyResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewShippingAgency extends ViewRecord
{
    protected static string $resource = ShippingAgencyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Ubah'),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
