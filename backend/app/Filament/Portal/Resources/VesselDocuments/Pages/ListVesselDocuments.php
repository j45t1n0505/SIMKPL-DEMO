<?php

namespace App\Filament\Portal\Resources\VesselDocuments\Pages;

use App\Enums\DocumentStatus;
use App\Filament\Portal\Resources\VesselDocuments\VesselDocumentResource;
use App\Models\VesselDocument;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListVesselDocuments extends ListRecords
{
    protected static string $resource = VesselDocumentResource::class;

    protected static ?string $title = 'Dokumen Kapal';

    public function getSubheading(): ?string
    {
        return 'Unduh dan pantau masa berlaku dokumen pelayaran seluruh armada.';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')->badge(VesselDocument::query()->count()),
            'valid' => Tab::make('Berlaku')
                ->icon('heroicon-o-check-circle')
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', DocumentStatus::Valid))
                ->badge(VesselDocument::query()->where('status', DocumentStatus::Valid)->count()),
            'expiring' => Tab::make('Akan Berakhir')
                ->icon('heroicon-o-clock')
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->expiringSoon())
                ->badge(VesselDocument::query()->expiringSoon()->count()),
            'expired' => Tab::make('Kedaluwarsa')
                ->icon('heroicon-o-x-circle')
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->expired())
                ->badge(VesselDocument::query()->expired()->count()),
        ];
    }
}
