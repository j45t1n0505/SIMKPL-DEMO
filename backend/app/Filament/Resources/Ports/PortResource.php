<?php

namespace App\Filament\Resources\Ports;

use App\Filament\Resources\Ports\Pages\CreatePort;
use App\Filament\Resources\Ports\Pages\EditPort;
use App\Filament\Resources\Ports\Pages\ListPorts;
use App\Filament\Resources\Ports\Pages\ViewPort;
use App\Filament\Resources\Ports\RelationManagers\BerthsRelationManager;
use App\Filament\Resources\Ports\Schemas\PortForm;
use App\Filament\Resources\Ports\Schemas\PortInfolist;
use App\Filament\Resources\Ports\Tables\PortsTable;
use App\Models\Port;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PortResource extends Resource
{
    protected static ?string $model = Port::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Pelabuhan';

    protected static ?string $modelLabel = 'Pelabuhan';

    protected static ?string $pluralModelLabel = 'Pelabuhan';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return PortForm::configure($schema);
    }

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
            'Status' => $record->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Port::query()->active()->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount(['berths', 'movements']);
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
            'create' => CreatePort::route('/create'),
            'view' => ViewPort::route('/{record}'),
            'edit' => EditPort::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
