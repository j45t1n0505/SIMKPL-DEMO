<?php

namespace App\Filament\Resources\VesselMovements;

use App\Filament\Resources\VesselDocuments\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\VesselMovements\Pages\CreateVesselMovement;
use App\Filament\Resources\VesselMovements\Pages\EditVesselMovement;
use App\Filament\Resources\VesselMovements\Pages\ListVesselMovements;
use App\Filament\Resources\VesselMovements\Pages\ViewVesselMovement;
use App\Filament\Resources\VesselMovements\Schemas\VesselMovementForm;
use App\Filament\Resources\VesselMovements\Schemas\VesselMovementInfolist;
use App\Filament\Resources\VesselMovements\Tables\VesselMovementsTable;
use App\Models\VesselMovement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class VesselMovementResource extends Resource
{
    protected static ?string $model = VesselMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Pergerakan Kapal';

    protected static ?string $modelLabel = 'Pergerakan Kapal';

    protected static ?string $pluralModelLabel = 'Pergerakan Kapal';

    protected static ?string $recordTitleAttribute = 'spb_number';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return VesselMovementForm::configure($schema);
    }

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

    public static function getNavigationBadge(): ?string
    {
        return (string) VesselMovement::query()->pending()->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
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
                'approvedBy:id,name',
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
            'create' => CreateVesselMovement::route('/create'),
            'view' => ViewVesselMovement::route('/{record}'),
            'edit' => EditVesselMovement::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
