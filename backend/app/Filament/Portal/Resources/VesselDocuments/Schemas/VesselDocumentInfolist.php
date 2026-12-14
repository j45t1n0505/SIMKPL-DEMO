<?php

namespace App\Filament\Portal\Resources\VesselDocuments\Schemas;

use App\Filament\Portal\Resources\VesselMovements\VesselMovementResource;
use App\Filament\Portal\Resources\Vessels\VesselResource;
use App\Models\VesselDocument;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VesselDocumentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Dokumen')
                    ->icon('heroicon-o-document-text')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('title')
                            ->label('Judul Dokumen')
                            ->weight('bold')
                            ->size('lg')
                            ->columnSpan(2),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->size('lg'),
                        TextEntry::make('document_number')->label('Nomor Dokumen')->badge()->color('gray')->copyable(),
                        TextEntry::make('type')->label('Jenis Dokumen')->badge(),
                        TextEntry::make('issued_by')->label('Diterbitkan Oleh')->placeholder('-'),
                        TextEntry::make('issued_at')->label('Tanggal Terbit')->date('d M Y')->placeholder('-'),
                        TextEntry::make('expires_at')->label('Tanggal Berakhir')->date('d M Y')->placeholder('Tidak berjangka'),
                        TextEntry::make('vessel.name')
                            ->label('Kapal')
                            ->url(fn (VesselDocument $record): string => VesselResource::getUrl('view', ['record' => $record->vessel_id]))
                            ->color('info'),
                        TextEntry::make('movement.spb_number')
                            ->label('Pergerakan')
                            ->badge()
                            ->color('info')
                            ->placeholder('Tidak terkait pergerakan')
                            ->url(fn (VesselDocument $record): ?string => $record->vessel_movement_id
                                ? VesselMovementResource::getUrl('view', ['record' => $record->vessel_movement_id])
                                : null),
                    ]),
                Section::make('Berkas')
                    ->icon('heroicon-o-paper-clip')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('file_name')->label('Nama Berkas'),
                        TextEntry::make('file_size_for_humans')->label('Ukuran'),
                        TextEntry::make('mime_type')->label('Tipe MIME')->badge()->color('gray'),
                        TextEntry::make('preview')
                            ->label('Pratinjau')
                            ->formatStateUsing(fn (): string => 'Buka PDF')
                            ->icon('heroicon-o-eye')
                            ->color('info')
                            ->url(fn (VesselDocument $record): string => route('documents.preview', $record)),
                        TextEntry::make('download')
                            ->label('Unduh')
                            ->formatStateUsing(fn (): string => 'Unduh PDF')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('success')
                            ->url(fn (VesselDocument $record): string => route('documents.download', $record)),
                        TextEntry::make('notes')->label('Catatan')->columnSpanFull()->placeholder('-'),
                    ]),
                Section::make('Audit')
                    ->icon('heroicon-o-clock')
                    ->columns(3)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('uploader.name')->label('Diunggah Oleh')->placeholder('-'),
                        TextEntry::make('created_at')->label('Dibuat')->dateTime('d M Y H:i'),
                        TextEntry::make('updated_at')->label('Diperbarui')->dateTime('d M Y H:i'),
                    ]),
            ]);
    }
}
