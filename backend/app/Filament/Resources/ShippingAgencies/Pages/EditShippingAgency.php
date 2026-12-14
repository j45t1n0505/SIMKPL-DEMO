<?php

namespace App\Filament\Resources\ShippingAgencies\Pages;

use App\Filament\Resources\ShippingAgencies\ShippingAgencyResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditShippingAgency extends EditRecord
{
    protected static string $resource = ShippingAgencyResource::class;

    protected static ?string $title = 'Ubah Agen Pelayaran';

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
