<?php

namespace App\Filament\Portal\Resources\VesselDocuments;

use App\Filament\Portal\Resources\Concerns\ReadOnlyResource;
use App\Filament\Portal\Resources\VesselDocuments\Pages\ListVesselDocuments;
use App\Filament\Portal\Resources\VesselDocuments\Pages\ViewVesselDocument;
use App\Filament\Portal\Resources\VesselDocuments\Schemas\VesselDocumentInfolist;
use App\Filament\Portal\Resources\VesselDocuments\Tables\VesselDocumentsTable;
use App\Models\VesselDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VesselDocumentResource extends Resource
{
    use ReadOnlyResource;

    protected static ?string $model = VesselDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Data Maritim';

    protected static ?string $navigationLabel = 'Dokumen Kapal';

    protected static ?string $modelLabel = 'Dokumen Kapal';

    protected static ?string $pluralModelLabel = 'Dokumen Kapal';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 6;

    public static function infolist(Schema $schema): Schema
    {
        return VesselDocumentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VesselDocumentsTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'document_number', 'vessel.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Kapal' => $record->vessel?->name ?? '-',
            'Nomor' => $record->document_number,
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['vessel:id,name,imo_number', 'movement:id,spb_number,vessel_id']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVesselDocuments::route('/'),
            'view' => ViewVesselDocument::route('/{record}'),
        ];
    }
}
