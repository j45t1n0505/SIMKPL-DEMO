<?php

namespace App\Filament\Resources\Berths;

use App\Filament\Resources\Berths\Pages\CreateBerth;
use App\Filament\Resources\Berths\Pages\EditBerth;
use App\Filament\Resources\Berths\Pages\ListBerths;
use App\Filament\Resources\Berths\Pages\ViewBerth;
use App\Filament\Resources\Berths\Schemas\BerthForm;
use App\Filament\Resources\Berths\Schemas\BerthInfolist;
use App\Filament\Resources\Berths\Tables\BerthsTable;
use App\Models\Berth;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BerthResource extends Resource
{
    protected static ?string $model = Berth::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Dermaga';

    protected static ?string $modelLabel = 'Dermaga';

    protected static ?string $pluralModelLabel = 'Dermaga';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return BerthForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BerthInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BerthsTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'name', 'port.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Pelabuhan' => $record->port?->name ?? '-',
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
            ->with('port')
            ->withCount('movements');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBerths::route('/'),
            'create' => CreateBerth::route('/create'),
            'view' => ViewBerth::route('/{record}'),
            'edit' => EditBerth::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
