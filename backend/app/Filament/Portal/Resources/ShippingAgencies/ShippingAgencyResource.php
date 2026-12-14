<?php

namespace App\Filament\Portal\Resources\ShippingAgencies;

use App\Filament\Portal\Resources\Concerns\ReadOnlyResource;
use App\Filament\Portal\Resources\ShippingAgencies\Pages\ListShippingAgencies;
use App\Filament\Portal\Resources\ShippingAgencies\Pages\ViewShippingAgency;
use App\Filament\Portal\Resources\ShippingAgencies\Schemas\ShippingAgencyInfolist;
use App\Filament\Portal\Resources\ShippingAgencies\Tables\ShippingAgenciesTable;
use App\Models\ShippingAgency;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShippingAgencyResource extends Resource
{
    use ReadOnlyResource;

    protected static ?string $model = ShippingAgency::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Maritim';

    protected static ?string $navigationLabel = 'Agen Pelayaran';

    protected static ?string $modelLabel = 'Agen Pelayaran';

    protected static ?string $pluralModelLabel = 'Agen Pelayaran';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return ShippingAgencyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShippingAgenciesTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'name', 'contact_person', 'city'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Kode' => $record->code,
            'Kota' => $record->city,
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('vessels');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShippingAgencies::route('/'),
            'view' => ViewShippingAgency::route('/{record}'),
        ];
    }
}
