<?php

namespace App\Filament\Resources\VesselDocuments\Pages;

use App\Filament\Resources\VesselDocuments\VesselDocumentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditVesselDocument extends EditRecord
{
    protected static string $resource = VesselDocumentResource::class;

    protected static ?string $title = 'Ubah Dokumen Kapal';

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
