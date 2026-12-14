<?php

namespace App\Filament\Portal\Resources\VesselDocuments\Tables;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\VesselDocument;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VesselDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Dokumen')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (VesselDocument $record): string => $record->document_number),
                TextColumn::make('vessel.name')
                    ->label('Kapal')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->sortable(),
                TextColumn::make('issued_at')
                    ->label('Terbit')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('expires_at')
                    ->label('Berakhir')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder('Tidak berjangka')
                    ->color(fn (VesselDocument $record): string => $record->status?->getColor() ?? 'gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('file_size_for_humans')
                    ->label('Ukuran')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('movement.spb_number')
                    ->label('SPB')
                    ->badge()
                    ->color('info')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('vessel_id')
                    ->label('Kapal')
                    ->relationship('vessel', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('type')
                    ->label('Jenis Dokumen')
                    ->options(DocumentType::options()),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(DocumentStatus::options()),
                Filter::make('expiring')
                    ->label('Akan Berakhir (30 Hari)')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->expiringSoon()),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat'),
                Action::make('preview')
                    ->label('Pratinjau')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn (VesselDocument $record): string => route('documents.preview', $record))
                    ->openUrlInNewTab()
                    ->authorize('preview'),
                Action::make('download')
                    ->label('Unduh')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->url(fn (VesselDocument $record): string => route('documents.download', $record))
                    ->openUrlInNewTab()
                    ->authorize('download'),
            ]);
    }
}
