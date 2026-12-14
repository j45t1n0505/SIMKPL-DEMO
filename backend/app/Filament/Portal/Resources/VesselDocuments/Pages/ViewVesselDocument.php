<?php

namespace App\Filament\Portal\Resources\VesselDocuments\Pages;

use App\Filament\Portal\Resources\VesselDocuments\VesselDocumentResource;
use App\Models\VesselDocument;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewVesselDocument extends ViewRecord
{
    protected static string $resource = VesselDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Pratinjau PDF')
                ->icon('heroicon-o-eye')
                ->color('info')
                ->url(fn (VesselDocument $record): string => route('documents.preview', $record))
                ->openUrlInNewTab()
                ->authorize('preview'),
            Action::make('download')
                ->label('Unduh PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn (VesselDocument $record): string => route('documents.download', $record))
                ->openUrlInNewTab()
                ->authorize('download'),
        ];
    }
}
