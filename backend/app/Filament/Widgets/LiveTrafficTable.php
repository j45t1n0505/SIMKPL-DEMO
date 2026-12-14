<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\VesselMovements\VesselMovementResource;
use App\Models\VesselMovement;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LiveTrafficTable extends TableWidget
{
    protected ?string $pollingInterval = '30s';

    protected int|string|array $columnSpan = 'full';

    protected function getTableQuery(): Builder
    {
        return VesselMovement::query()
            ->today()
            ->with(['vessel:id,name,imo_number', 'port:id,name', 'originPort:id,name', 'destinationPort:id,name', 'berth:id,name'])
            ->orderByDesc('arrival_at')
            ->orderByDesc('departure_at');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Traffic Board — Kapal Hari Ini')
            ->description('Diperbarui otomatis setiap 30 detik.')
            ->poll('30s')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('reference_number')
                    ->label('PKK')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
                TextColumn::make('spb_number')
                    ->label('SPB')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                TextColumn::make('vessel.name')
                    ->label('Kapal')
                    ->weight('semibold')
                    ->description(fn (VesselMovement $record): ?string => $record->vessel?->imo_number),
                TextColumn::make('route_label')
                    ->label('Rute')
                    ->placeholder('—'),
                TextColumn::make('port.name')->label('Pelabuhan'),
                TextColumn::make('berth.name')->label('Dermaga')->placeholder('—'),
                TextColumn::make('movement_type')
                    ->label('Arah')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('schedule')
                    ->label('Jadwal')
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Detail')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (VesselMovement $record): string => VesselMovementResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
