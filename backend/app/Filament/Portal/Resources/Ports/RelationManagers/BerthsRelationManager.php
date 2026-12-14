<?php

namespace App\Filament\Portal\Resources\Ports\RelationManagers;

use App\Filament\Portal\Resources\Berths\BerthResource;
use App\Filament\Portal\Resources\Concerns\ReadOnlyRelationManager;
use Filament\Resources\RelationManagers\RelationManager;

class BerthsRelationManager extends RelationManager
{
    use ReadOnlyRelationManager;

    protected static string $relationship = 'berths';

    protected static ?string $relatedResource = BerthResource::class;

    protected static ?string $title = 'Dermaga Pelabuhan';

    protected static ?bool $isLazyLoaded = false;
}
