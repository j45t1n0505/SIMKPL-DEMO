<?php

namespace App\Filament\Portal\Resources\Ports;

use App\Filament\Portal\Resources\Concerns\ReadOnlyResource;
use App\Filament\Portal\Resources\Ports\Pages\ListPorts;
use App\Filament\Portal\Resources\Ports\Pages\ViewPort;
use App\Filament\Portal\Resources\Ports\RelationManagers\BerthsRelationManager;
use App\Filament\Portal\Resources\Ports\Schemas\PortInfolist;
use App\Filament\Portal\Resources\Ports\Tables\PortsTable;
use App\Models\Port;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PortResource extends Resource
{
    use ReadOnlyResource;

    protected static ?string $model = Port::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Maritim';

    protected static ?string $navigationLabel = 'Pelabuhan';

    protected static ?string $modelLabel = 'Pelabuhan';

    protected static ?string $pluralModelLabel = 'Pelabuhan';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return PortInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PortsTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'name', 'city', 'province'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Kode' => $record->code,
            'Lokasi' => "{$record->city}, {$record->province}",
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('berths');
    }

    public static function getRelations(): array
    {
        return [
            BerthsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPorts::route('/'),
            'view' => ViewPort::route('/{record}'),
        ];
    }
}
