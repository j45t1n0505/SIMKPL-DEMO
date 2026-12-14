<?php

namespace App\Filament\Resources\ShippingAgencies;

use App\Filament\Resources\ShippingAgencies\Pages\CreateShippingAgency;
use App\Filament\Resources\ShippingAgencies\Pages\EditShippingAgency;
use App\Filament\Resources\ShippingAgencies\Pages\ListShippingAgencies;
use App\Filament\Resources\ShippingAgencies\Pages\ViewShippingAgency;
use App\Filament\Resources\ShippingAgencies\Schemas\ShippingAgencyForm;
use App\Filament\Resources\ShippingAgencies\Schemas\ShippingAgencyInfolist;
use App\Filament\Resources\ShippingAgencies\Tables\ShippingAgenciesTable;
use App\Models\ShippingAgency;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ShippingAgencyResource extends Resource
{
    protected static ?string $model = ShippingAgency::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Agen Pelayaran';

    protected static ?string $modelLabel = 'Agen Pelayaran';

    protected static ?string $pluralModelLabel = 'Agen Pelayaran';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return ShippingAgencyForm::configure($schema);
    }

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
        return ['code', 'name', 'contact_person', 'city', 'email'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Kode' => $record->code,
            'Kontak' => $record->contact_person ?? '-',
            'Kota' => $record->city,
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount(['vessels', 'movements']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShippingAgencies::route('/'),
            'create' => CreateShippingAgency::route('/create'),
            'view' => ViewShippingAgency::route('/{record}'),
            'edit' => EditShippingAgency::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
