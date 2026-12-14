<?php

namespace App\Filament\Resources\VesselDocuments\Pages;

use App\Filament\Resources\VesselDocuments\VesselDocumentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateVesselDocument extends CreateRecord
{
    protected static string $resource = VesselDocumentResource::class;

    protected static ?string $title = 'Unggah Dokumen Kapal';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['uploaded_by'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
