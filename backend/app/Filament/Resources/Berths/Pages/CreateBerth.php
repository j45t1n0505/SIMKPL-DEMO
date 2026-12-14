<?php

namespace App\Filament\Resources\Berths\Pages;

use App\Filament\Resources\Berths\BerthResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBerth extends CreateRecord
{
    protected static string $resource = BerthResource::class;

    protected static ?string $title = 'Tambah Dermaga';

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
