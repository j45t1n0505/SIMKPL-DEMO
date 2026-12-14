<?php

namespace App\Filament\Portal\Resources\Berths\Tables;

use App\Enums\BerthType;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class BerthsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label('Dermaga')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                TextColumn::make('port.name')
                    ->label('Pelabuhan')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record): ?string => $record->port?->city),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->sortable(),
                TextColumn::make('length_m')
                    ->label('Panjang')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' m')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('depth_m')
                    ->label('Kedalaman')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' m')
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('capacity_gt')
                    ->label('Kapasitas')
                    ->numeric()
                    ->suffix(' GT')
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('movements_count')
                    ->label('Pergerakan')
                    ->numeric()
                    ->badge()
                    ->color('info'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('port_id')
                    ->label('Pelabuhan')
                    ->relationship('port', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('type')
                    ->label('Jenis Dermaga')
                    ->options(BerthType::options()),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->placeholder('Semua status')
                    ->trueLabel('Hanya aktif')
                    ->falseLabel('Hanya nonaktif'),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat'),
            ]);
    }
}
