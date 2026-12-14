<?php

namespace App\Filament\Portal\Resources\VesselMovements\Tables;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Exports\VesselMovementExport;
use App\Models\VesselMovement;
use App\Support\MovementFilterSummary;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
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
                    ->placeholder('-'),
                TextColumn::make('movement_type')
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
                TextColumn::make('documents_count')
                    ->label('Dokumen')
                    ->numeric()
                    ->badge()
                    ->color('gray'),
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
                ViewAction::make()->label('Lihat'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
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
                ]),
            ]);
    }
}
