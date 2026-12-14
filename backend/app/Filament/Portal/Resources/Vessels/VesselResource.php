<?php

namespace App\Filament\Portal\Resources\Vessels;

use App\Filament\Portal\Resources\Concerns\ReadOnlyResource;
use App\Filament\Portal\Resources\VesselDocuments\RelationManagers\DocumentsRelationManager;
use App\Filament\Portal\Resources\Vessels\Pages\ListVessels;
use App\Filament\Portal\Resources\Vessels\Pages\ViewVessel;
use App\Filament\Portal\Resources\Vessels\Schemas\VesselInfolist;
use App\Filament\Portal\Resources\Vessels\Tables\VesselsTable;
use App\Models\Vessel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VesselResource extends Resource
{
    use ReadOnlyResource;

    protected static ?string $model = Vessel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Maritim';

    protected static ?string $navigationLabel = 'Kapal';

    protected static ?string $modelLabel = 'Kapal';

    protected static ?string $pluralModelLabel = 'Kapal';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 4;

    public static function infolist(Schema $schema): Schema
    {
        return VesselInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VesselsTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'imo_number', 'call_sign'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'IMO' => $record->imo_number ?? '-',
            'Bendera' => $record->flag,
            'Jenis' => $record->type?->getLabel() ?? '-',
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('shippingAgency')
            ->withCount(['movements', 'documents']);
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
            'index' => ListVessels::route('/'),
            'view' => ViewVessel::route('/{record}'),
        ];
    }
}
