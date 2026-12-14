<?php

namespace App\Filament\Portal\Resources\Vessels\Schemas;

use App\Filament\Portal\Resources\ShippingAgencies\ShippingAgencyResource;
use App\Filament\Portal\Resources\VesselMovements\VesselMovementResource;
use App\Models\Vessel;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VesselInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Kapal')
                    ->icon('heroicon-o-paper-airplane')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')->label('Nama Kapal')->weight('bold')->size('lg')->columnSpan(2),
                        TextEntry::make('is_active')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('imo_number')->label('IMO')->placeholder('-')->copyable(),
                        TextEntry::make('mmsi')->label('MMSI')->placeholder('-')->copyable(),
                        TextEntry::make('call_sign')->label('Call Sign')->placeholder('-')->copyable(),
                        TextEntry::make('registration_number')->label('Nomor Registrasi')->placeholder('-'),
                        TextEntry::make('type')->label('Jenis Kapal')->badge(),
                        TextEntry::make('flag')->label('Bendera'),
                        TextEntry::make('shippingAgency.name')
                            ->label('Agen Pelayaran')
                            ->url(fn (Vessel $record): string => ShippingAgencyResource::getUrl('view', ['record' => $record->shipping_agency_id]))
                            ->color('info'),
                    ]),
                Section::make('Dimensi dan Tonase')
                    ->icon('heroicon-o-scale')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('gross_tonnage')->label('Gross Tonnage')->numeric(decimalPlaces: 2)->suffix(' GT')->placeholder('-'),
                        TextEntry::make('net_tonnage')->label('Net Tonnage')->numeric(decimalPlaces: 2)->suffix(' NT')->placeholder('-'),
                        TextEntry::make('year_built')->label('Tahun Pembuatan')->numeric()->placeholder('-'),
                        TextEntry::make('length_overall')->label('LOA')->numeric(decimalPlaces: 2)->suffix(' m')->placeholder('-'),
                        TextEntry::make('breadth')->label('Breadth')->numeric(decimalPlaces: 2)->suffix(' m')->placeholder('-'),
                        TextEntry::make('depth')->label('Depth')->numeric(decimalPlaces: 2)->suffix(' m')->placeholder('-'),
                    ]),
                Section::make('Kepemilikan dan Nakhoda')
                    ->icon('heroicon-o-user-group')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('owner_name')->label('Pemilik')->placeholder('-'),
                        TextEntry::make('master_name')->label('Nakhoda')->placeholder('-'),
                        TextEntry::make('notes')->label('Catatan')->columnSpanFull()->placeholder('-'),
                    ]),
                Section::make('Statistik')
                    ->icon('heroicon-o-chart-bar')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('movements_count')
                            ->label('Pergerakan')
                            ->state(fn (Vessel $record): int => $record->movements()->count())
                            ->numeric()
                            ->size('lg')
                            ->weight('bold'),
                        TextEntry::make('documents_count')
                            ->label('Dokumen')
                            ->state(fn (Vessel $record): int => $record->documents()->count())
                            ->numeric(),
                        TextEntry::make('expired_documents_count')
                            ->label('Dokumen Kedaluwarsa')
                            ->state(fn (Vessel $record): int => $record->documents()->expired()->count())
                            ->numeric()
                            ->badge()
                            ->color('danger'),
                    ]),
                Section::make('Dokumen Kapal')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('documents')
                            ->hiddenLabel()
                            ->placeholder('Belum ada dokumen kapal.')
                            ->columns(5)
                            ->schema([
                                TextEntry::make('title')->label('Dokumen')->weight('semibold'),
                                TextEntry::make('document_number')->label('Nomor'),
                                TextEntry::make('type')->label('Jenis')->badge(),
                                TextEntry::make('expires_at')->label('Berakhir')->date('d M Y')->placeholder('—'),
                                TextEntry::make('status')->label('Status')->badge(),
                            ]),
                    ]),
                Section::make('Riwayat Pergerakan')
                    ->icon('heroicon-o-clock')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('movements')
                            ->hiddenLabel()
                            ->placeholder('Belum ada riwayat pergerakan.')
                            ->columns(5)
                            ->schema([
                                TextEntry::make('spb_number')
                                    ->label('SPB')
                                    ->badge()
                                    ->color('info')
                                    ->url(fn ($record): string => VesselMovementResource::getUrl('view', ['record' => $record->id])),
                                TextEntry::make('port.name')->label('Pelabuhan'),
                                TextEntry::make('movement_type')->label('Jenis')->badge(),
                                TextEntry::make('status')->label('Status')->badge(),
                                TextEntry::make('schedule')->label('Jadwal')->placeholder('-'),
                            ]),
                    ]),
            ]);
    }
}
