<?php

namespace App\Filament\Resources\VesselMovements\Pages;

use App\Enums\MovementStatus;
use App\Filament\Resources\VesselMovements\VesselMovementResource;
use App\Models\VesselMovement;
use App\Services\VesselMovementService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;

class ViewVesselMovement extends ViewRecord
{
    protected static string $resource = VesselMovementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label('Setujui SPB')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Setujui Surat Persetujuan Berlayar')
                ->visible(fn (VesselMovement $record): bool => $record->canBeApproved())
                ->authorize('approve')
                ->action(fn (VesselMovement $record) => app(VesselMovementService::class)->approve($record, auth()->user()))
                ->successNotificationTitle('SPB berhasil disetujui'),
            Action::make('reject')
                ->label('Tolak')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->modalHeading('Tolak Pengajuan SPB')
                ->modalSubmitActionLabel('Tolak Pengajuan')
                ->schema([
                    Textarea::make('rejection_reason')
                        ->label('Alasan Penolakan')
                        ->required()
                        ->rows(4)
                        ->maxLength(1000),
                ])
                ->visible(fn (VesselMovement $record): bool => $record->status === MovementStatus::Pending)
                ->authorize('reject')
                ->action(fn (VesselMovement $record, array $data) => app(VesselMovementService::class)->reject($record, auth()->user(), $data['rejection_reason']))
                ->successNotificationTitle('Pengajuan SPB ditolak'),
            EditAction::make()->label('Ubah'),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
