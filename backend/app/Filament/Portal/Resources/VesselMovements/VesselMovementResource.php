<?php

namespace App\Filament\Portal\Resources\VesselMovements;

use App\Filament\Portal\Resources\Concerns\ReadOnlyResource;
use App\Filament\Portal\Resources\VesselDocuments\RelationManagers\DocumentsRelationManager;
use App\Filament\Portal\Resources\VesselMovements\Pages\ListVesselMovements;
use App\Filament\Portal\Resources\VesselMovements\Pages\ViewVesselMovement;
use App\Filament\Portal\Resources\VesselMovements\Schemas\VesselMovementInfolist;
use App\Filament\Portal\Resources\VesselMovements\Tables\VesselMovementsTable;
use App\Models\VesselMovement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VesselMovementResource extends Resource
{
    use ReadOnlyResource;

    protected static ?string $model = VesselMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Maritim';

    protected static ?string $navigationLabel = 'Pergerakan Kapal';

    protected static ?string $modelLabel = 'Pergerakan Kapal';

    protected static ?string $pluralModelLabel = 'Pergerakan Kapal';

    protected static ?string $recordTitleAttribute = 'spb_number';

    protected static ?int $navigationSort = 5;

    public static function infolist(Schema $schema): Schema
    {
        return VesselMovementInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VesselMovementsTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['reference_number', 'spb_number', 'voyage_number', 'captain_name', 'vessel.name', 'vessel.imo_number'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Kapal' => $record->vessel?->name ?? '-',
            'Status' => $record->status?->getLabel() ?? '-',
            'Pelabuhan' => $record->port?->name ?? '-',
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'vessel:id,name,imo_number,flag,type,shipping_agency_id',
                'vessel.shippingAgency:id,name',
                'port:id,name,city',
                'originPort:id,name',
                'destinationPort:id,name',
                'berth:id,name,port_id',
                'shippingAgency:id,name',
            ])
            ->withCount('documents');
    }

    public static function getRelations(): array
    {
        return [
            DocumentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVesselMovements::route('/'),
            'view' => ViewVesselMovement::route('/{record}'),
        ];
    }
}
