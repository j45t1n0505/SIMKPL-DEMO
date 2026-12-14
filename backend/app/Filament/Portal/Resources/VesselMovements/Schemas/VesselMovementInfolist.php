<?php

namespace App\Filament\Portal\Resources\VesselMovements\Schemas;

use App\Filament\Portal\Resources\Ports\PortResource;
use App\Filament\Portal\Resources\ShippingAgencies\ShippingAgencyResource;
use App\Filament\Portal\Resources\VesselDocuments\VesselDocumentResource;
use App\Filament\Portal\Resources\Vessels\VesselResource;
use App\Models\VesselDocument;
use App\Models\VesselMovement;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VesselMovementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Surat Persetujuan Berlayar')
                    ->icon('heroicon-o-document-check')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('reference_number')
                            ->label('Nomor PKK')
                            ->badge()
                            ->color('gray')
                            ->size('lg')
                            ->copyable()
                            ->placeholder('Belum diterbitkan'),
                        TextEntry::make('spb_number')
                            ->label('Nomor SPB')
                            ->badge()
                            ->color('info')
                            ->size('lg')
                            ->copyable()
                            ->placeholder('Belum diterbitkan'),
                        TextEntry::make('spb_date')
                            ->label('Tanggal SPB')
                            ->date('d F Y')
                            ->placeholder('Belum ditetapkan'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->size('lg'),
                        TextEntry::make('movement_type')
                            ->label('Jenis Pergerakan')
                            ->badge(),
                        TextEntry::make('submitted_at')
                            ->label('Diajukan pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('approved_at')
                            ->label('Diproses pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),
                        TextEntry::make('approvedBy.name')
                            ->label('Diproses oleh')
                            ->placeholder('-'),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan Penolakan')
                            ->color('danger')
                            ->placeholder('Tidak ada penolakan')
                            ->columnSpanFull()
                            ->visible(fn (VesselMovement $record): bool => filled($record->rejection_reason)),
                    ]),
                Section::make('Kapal dan Agen')
                    ->icon('heroicon-o-paper-airplane')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('vessel.name')
                            ->label('Nama Kapal')
                            ->weight('bold')
                            ->size('lg')
                            ->url(fn (VesselMovement $record): string => VesselResource::getUrl('view', ['record' => $record->vessel_id]))
                            ->color('info')
                            ->columnSpan(2),
                        TextEntry::make('vessel.imo_number')->label('IMO')->placeholder('-'),
                        TextEntry::make('vessel.call_sign')->label('Call Sign')->placeholder('-'),
                        TextEntry::make('vessel.type')->label('Jenis Kapal')->badge(),
                        TextEntry::make('vessel.flag')->label('Bendera'),
                        TextEntry::make('vessel.gross_tonnage')->label('GT')->numeric(decimalPlaces: 2)->placeholder('-'),
                        TextEntry::make('captain_name')->label('Nakhoda')->placeholder('-'),
                        TextEntry::make('shippingAgency.name')
                            ->label('Agen Pelayaran')
                            ->placeholder('-')
                            ->url(fn (VesselMovement $record): ?string => $record->shipping_agency_id
                                ? ShippingAgencyResource::getUrl('view', ['record' => $record->shipping_agency_id])
                                : null)
                            ->color('info'),
                        TextEntry::make('voyage_number')->label('Voyage')->placeholder('-'),
                        TextEntry::make('purpose')->label('Tujuan')->placeholder('-'),
                    ]),
                Section::make('Rute dan Jadwal')
                    ->icon('heroicon-o-map')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('originPort.name')
                            ->label('Pelabuhan Asal')
                            ->url(fn (VesselMovement $record): ?string => $record->origin_port_id
                                ? PortResource::getUrl('view', ['record' => $record->origin_port_id])
                                : null)
                            ->color('info')
                            ->placeholder('-'),
                        TextEntry::make('destinationPort.name')
                            ->label('Pelabuhan Tujuan')
                            ->url(fn (VesselMovement $record): ?string => $record->destination_port_id
                                ? PortResource::getUrl('view', ['record' => $record->destination_port_id])
                                : null)
                            ->color('info')
                            ->placeholder('-'),
                        TextEntry::make('port.name')
                            ->label('Pelabuhan Singgah')
                            ->url(fn (VesselMovement $record): string => PortResource::getUrl('view', ['record' => $record->port_id]))
                            ->color('info'),
                        TextEntry::make('berth.name')->label('Dermaga')->placeholder('-'),
                        TextEntry::make('eta')->label('ETA — Rencana Tiba')->dateTime('d M Y H:i')->placeholder('-'),
                        TextEntry::make('ata')->label('ATA — Tiba Aktual')->dateTime('d M Y H:i')->placeholder('-'),
                        TextEntry::make('atb')->label('ATB — Waktu Tambat')->dateTime('d M Y H:i')->placeholder('-'),
                        TextEntry::make('etd')->label('ETD — Rencana Berangkat')->dateTime('d M Y H:i')->placeholder('-'),
                        TextEntry::make('atd')->label('ATD — Berangkat Aktual')->dateTime('d M Y H:i')->placeholder('-'),
                        TextEntry::make('duration_at_berth')
                            ->label('Durasi Sandar')
                            ->numeric(decimalPlaces: 2)
                            ->suffix(' jam')
                            ->placeholder('-'),
                    ]),
                Section::make('Muatan dan Awak')
                    ->icon('heroicon-o-user-group')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('crew_count')->label('ABK')->numeric()->suffix(' orang'),
                        TextEntry::make('passenger_count')->label('Penumpang')->numeric()->suffix(' orang'),
                        TextEntry::make('cargo_tonnage')->label('Tonase')->numeric(decimalPlaces: 2)->suffix(' ton')->placeholder('-'),
                        TextEntry::make('cargo_description')->label('Jenis Kargo')->placeholder('-')->columnSpanFull(),
                        TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                    ]),
                Section::make('Dokumen Pergerakan')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('documents')
                            ->hiddenLabel()
                            ->placeholder('Belum ada dokumen terkait pergerakan ini.')
                            ->columns(6)
                            ->schema([
                                TextEntry::make('title')->label('Dokumen')->weight('semibold'),
                                TextEntry::make('document_number')->label('Nomor'),
                                TextEntry::make('type')->label('Jenis')->badge(),
                                TextEntry::make('expires_at')->label('Berakhir')->date('d M Y')->placeholder('—'),
                                TextEntry::make('status')->label('Status')->badge(),
                                TextEntry::make('file_name')
                                    ->label('Unduh')
                                    ->icon('heroicon-o-arrow-down-tray')
                                    ->color('info')
                                    ->url(fn (VesselDocument $record): string => route('documents.download', $record))
                                    ->formatStateUsing(fn (): string => 'Unduh PDF'),
                            ]),
                    ]),
                Section::make('Tautan Terkait')
                    ->icon('heroicon-o-link')
                    ->schema([
                        TextEntry::make('document_link')
                            ->label('Dokumen Kapal')
                            ->formatStateUsing(fn (): string => 'Lihat semua dokumen kapal ini')
                            ->icon('heroicon-o-document-text')
                            ->color('info')
                            ->url(fn (VesselMovement $record): string => VesselDocumentResource::getUrl('index', [
                                'tableFilters' => ['vessel_id' => ['value' => $record->vessel_id]],
                            ])),
                    ]),
            ]);
    }
}
