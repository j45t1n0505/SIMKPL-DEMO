<?php

namespace App\Filament\Resources\VesselDocuments;

use App\Filament\Resources\VesselDocuments\Pages\CreateVesselDocument;
use App\Filament\Resources\VesselDocuments\Pages\EditVesselDocument;
use App\Filament\Resources\VesselDocuments\Pages\ListVesselDocuments;
use App\Filament\Resources\VesselDocuments\Pages\ViewVesselDocument;
use App\Filament\Resources\VesselDocuments\Schemas\VesselDocumentForm;
use App\Filament\Resources\VesselDocuments\Schemas\VesselDocumentInfolist;
use App\Filament\Resources\VesselDocuments\Tables\VesselDocumentsTable;
use App\Models\VesselDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class VesselDocumentResource extends Resource
{
    protected static ?string $model = VesselDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Dokumen';

    protected static ?string $navigationLabel = 'Dokumen Kapal';

    protected static ?string $modelLabel = 'Dokumen Kapal';

    protected static ?string $pluralModelLabel = 'Dokumen Kapal';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return VesselDocumentForm::configure($schema);
    }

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
            'Status' => $record->status?->getLabel() ?? '-',
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) VesselDocument::query()->expiringSoon()->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['vessel:id,name,imo_number', 'movement:id,spb_number,vessel_id', 'uploader:id,name']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVesselDocuments::route('/'),
            'create' => CreateVesselDocument::route('/create'),
            'view' => ViewVesselDocument::route('/{record}'),
            'edit' => EditVesselDocument::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
