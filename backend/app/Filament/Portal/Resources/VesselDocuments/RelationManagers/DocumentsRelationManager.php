<?php

namespace App\Filament\Portal\Resources\VesselDocuments\RelationManagers;

use App\Filament\Portal\Resources\Concerns\ReadOnlyRelationManager;
use App\Filament\Portal\Resources\VesselDocuments\VesselDocumentResource;
use Filament\Resources\RelationManagers\RelationManager;

class DocumentsRelationManager extends RelationManager
{
    use ReadOnlyRelationManager;

    protected static string $relationship = 'documents';

    protected static ?string $relatedResource = VesselDocumentResource::class;

    protected static ?string $title = 'Dokumen Kapal';

    protected static ?bool $isLazyLoaded = false;
}
