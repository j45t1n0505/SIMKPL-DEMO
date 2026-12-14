<?php

namespace App\Filament\Resources\Vessels\Tables;

use App\Enums\VesselType;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class VesselsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Kapal')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn ($record): string => collect([$record->imo_number, $record->call_sign])->filter()->implode(' • ') ?: 'Tanpa identitas'),
                TextColumn::make('shippingAgency.name')
                    ->label('Agen')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->sortable(),
                TextColumn::make('flag')
                    ->label('Bendera')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('gross_tonnage')
                    ->label('GT')
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('year_built')
                    ->label('Tahun')
                    ->numeric()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('movements_count')
                    ->label('Pergerakan')
                    ->numeric()
                    ->badge()
                    ->color('info'),
                TextColumn::make('documents_count')
                    ->label('Dokumen')
                    ->numeric()
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('shipping_agency_id')
                    ->label('Agen Pelayaran')
                    ->relationship('shippingAgency', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('type')
                    ->label('Jenis Kapal')
                    ->options(VesselType::options()),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->placeholder('Semua status')
                    ->trueLabel('Hanya aktif')
                    ->falseLabel('Hanya nonaktif'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
