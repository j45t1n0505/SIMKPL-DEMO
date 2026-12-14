<?php

namespace App\Filament\Resources\VesselMovements\Tables;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Exports\VesselMovementExport;
use App\Models\VesselMovement;
use App\Services\VesselMovementService;
use App\Support\MovementFilterSummary;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Facades\Excel;

class VesselMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference_number')
                    ->label('No. PKK')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->badge()
                    ->color('gray')
                    ->placeholder('Belum terbit'),
                TextColumn::make('spb_number')
                    ->label('Nomor SPB')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->badge()
                    ->color('info')
                    ->placeholder('Belum terbit')
                    ->description(fn (VesselMovement $record): ?string => $record->spb_date?->format('d M Y')),
                TextColumn::make('vessel.name')
                    ->label('Kapal')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (VesselMovement $record): string => collect([$record->vessel?->imo_number, $record->vessel?->flag])->filter()->implode(' • ')),
                TextColumn::make('port.name')
                    ->label('Pelabuhan')
                    ->searchable()
                    ->sortable()
                    ->description(fn (VesselMovement $record): ?string => $record->berth?->name),
                TextColumn::make('originPort.name')
                    ->label('Asal')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('-'),
                TextColumn::make('destinationPort.name')
                    ->label('Tujuan')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('-'),                TextColumn::make('movement_type')
                    ->label('Jenis')
                    ->badge()
                    ->icon(fn ($state) => $state instanceof MovementType ? $state->getIcon() : null)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('schedule')
                    ->label('Jadwal')
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('shippingAgency.name')
                    ->label('Agen')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('-'),
                TextColumn::make('berth.name')
                    ->label('Dermaga')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('-'),
                TextColumn::make('crew_count')
                    ->label('ABK')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('documents_count')
                    ->label('Dokumen')
                    ->numeric()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('approvedBy.name')
                    ->label('Disetujui Oleh')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('-'),
                TextColumn::make('approved_at')
                    ->label('Disetujui Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(MovementStatus::options()),
                SelectFilter::make('movement_type')
                    ->label('Jenis Pergerakan')
                    ->options(MovementType::options()),
                SelectFilter::make('port_id')
                    ->label('Pelabuhan')
                    ->relationship('port', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('shipping_agency_id')
                    ->label('Agen Pelayaran')
                    ->relationship('shippingAgency', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('period')
                    ->label('Periode')
                    ->schema([
                        DatePicker::make('from')->label('Dari Tanggal')->native(false),
                        DatePicker::make('until')->label('Sampai Tanggal')->native(false),
                    ])
                    ->columns(2)
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['from'] ?? null),
                                fn (Builder $query): Builder => $query->where(function (Builder $query) use ($data): void {
                                    $query->whereDate('arrival_at', '>=', $data['from'])
                                        ->orWhereDate('departure_at', '>=', $data['from'])
                                        ->orWhereDate('berthed_at', '>=', $data['from']);
                                }),
                            )
                            ->when(
                                filled($data['until'] ?? null),
                                fn (Builder $query): Builder => $query->where(function (Builder $query) use ($data): void {
                                    $query->whereDate('arrival_at', '<=', $data['until'])
                                        ->orWhereDate('departure_at', '<=', $data['until'])
                                        ->orWhereDate('berthed_at', '<=', $data['until']);
                                }),
                            );
                    }),
                TrashedFilter::make(),
            ])
            ->headerActions([
                Action::make('export')
                    ->label('Ekspor Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->authorize(fn (): bool => (bool) auth()->user()?->can('export', VesselMovement::class))
                    ->action(function (HasTable $livewire) {
                        $query = $livewire->getFilteredTableQuery();

                        abort_unless($query instanceof Builder, 403);

                        return Excel::download(
                            new VesselMovementExport(
                                $query,
                                MovementFilterSummary::make($livewire->tableFilters, $livewire->tableSearch),
                                auth()->user()?->name ?? 'SIMKPL',
                            ),
                            'laporan-pergerakan-kapal-'.now()->format('Ymd-His').'.xlsx',
                        );
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('submit')
                    ->label('Ajukan')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Ajukan Surat Persetujuan Berlayar')
                    ->modalDescription(fn (VesselMovement $record): string => "Ajukan SPB {$record->spb_number} untuk diverifikasi oleh petugas?")
                    ->visible(fn (VesselMovement $record): bool => in_array($record->status, [MovementStatus::Draft, MovementStatus::Rejected], true))
                    ->authorize('update')
                    ->action(fn (VesselMovement $record) => app(VesselMovementService::class)->submit($record))
                    ->successNotificationTitle('Pengajuan SPB berhasil dikirim'),
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui Surat Persetujuan Berlayar')
                    ->modalDescription(fn (VesselMovement $record): string => "Setujui SPB {$record->spb_number} untuk {$record->vessel?->name}?")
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
                            ->maxLength(1000)
                            ->placeholder('Jelaskan alasan penolakan secara jelas...'),
                    ])
                    ->visible(fn (VesselMovement $record): bool => $record->status === MovementStatus::Pending)
                    ->authorize('reject')
                    ->action(fn (VesselMovement $record, array $data) => app(VesselMovementService::class)->reject($record, auth()->user(), $data['rejection_reason']))
                    ->successNotificationTitle('Pengajuan SPB ditolak'),
                Action::make('complete')
                    ->label('Selesaikan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (VesselMovement $record): bool => $record->status === MovementStatus::Approved)
                    ->authorize('update')
                    ->action(fn (VesselMovement $record) => app(VesselMovementService::class)->complete($record))
                    ->successNotificationTitle('Pergerakan kapal diselesaikan'),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-no-symbol')
                    ->color('gray')
                    ->modalHeading('Batalkan Pergerakan Kapal')
                    ->modalSubmitActionLabel('Batalkan Pergerakan')
                    ->schema([
                        Textarea::make('reason')->label('Alasan Pembatalan')->rows(3)->maxLength(1000),
                    ])
                    ->visible(fn (VesselMovement $record): bool => ! in_array($record->status, [MovementStatus::Completed, MovementStatus::Cancelled], true))
                    ->authorize('update')
                    ->action(fn (VesselMovement $record, array $data) => app(VesselMovementService::class)->cancel($record, $data['reason'] ?? null))
                    ->successNotificationTitle('Pergerakan kapal dibatalkan'),
                ActionGroup::make([
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ])
                    ->icon('heroicon-o-ellipsis-horizontal')
                    ->tooltip('Aksi lainnya'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
                BulkAction::make('exportSelected')
                    ->label('Ekspor yang Dipilih')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->authorize('export', VesselMovement::class)
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records) {
                        return Excel::download(
                            new VesselMovementExport(
                                VesselMovement::query()->whereKey($records->modelKeys()),
                                'Data terpilih ('.$records->count().' pergerakan)',
                                auth()->user()?->name ?? 'SIMKPL',
                            ),
                            'laporan-pergerakan-kapal-terpilih-'.now()->format('Ymd-His').'.xlsx',
                        );
                    }),
            ]);
    }
}
