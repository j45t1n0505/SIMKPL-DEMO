<?php

namespace App\Filament\Resources\VesselMovements\Schemas;

use App\Enums\MovementType;
use App\Models\Berth;
use App\Models\Vessel;
use App\Models\VesselMovement;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class VesselMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Detail Pergerakan')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Kapal & Rute')
                            ->icon('heroicon-o-paper-airplane')
                            ->schema([
                                Section::make('Penugasan Kapal')
                                    ->description('Pilih kapal, pelabuhan, dan dermaga yang akan digunakan.')
                                    ->columns(3)
                                    ->schema([
                                        Select::make('vessel_id')
                                            ->label('Kapal')
                                            ->relationship('vessel', 'name')
                                            ->getOptionLabelFromRecordUsing(fn (Vessel $record): string => $record->display_name)
                                            ->searchable(['name', 'imo_number', 'call_sign'])
                                            ->preload()
                                            ->required()
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, Get $get): void {
                                                $vessel = Vessel::find($get('vessel_id'));

                                                if ($vessel !== null) {
                                                    $set('shipping_agency_id', $vessel->shipping_agency_id);

                                                    if (blank($get('captain_name'))) {
                                                        $set('captain_name', $vessel->master_name);
                                                    }
                                                }
                                            })
                                            ->columnSpan(2),
                                        Select::make('movement_type')
                                            ->label('Jenis Pergerakan')
                                            ->options(MovementType::class)
                                            ->default(MovementType::Arrival->value)
                                            ->required()
                                            ->native(false)
                                            ->live(),
                                        Select::make('port_id')
                                            ->label('Pelabuhan Singgah')
                                            ->relationship('port', 'name')
                                            ->searchable(['name', 'code'])
                                            ->preload()
                                            ->required()
                                            ->native(false)
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, Get $get, $state): void {
                                                $set('berth_id', null);

                                                $type = $get('movement_type');
                                                $type = $type instanceof MovementType ? $type : MovementType::tryFrom((string) $type);

                                                if ($type === MovementType::Arrival) {
                                                    $set('destination_port_id', $state);
                                                }

                                                if ($type === MovementType::Departure) {
                                                    $set('origin_port_id', $state);
                                                }
                                            }),
                                        Select::make('berth_id')
                                            ->label('Dermaga')
                                            ->options(fn (Get $get): array => Berth::query()
                                                ->where('port_id', $get('port_id'))
                                                ->orderBy('name')
                                                ->pluck('name', 'id')
                                                ->all())
                                            ->searchable()
                                            ->native(false)
                                            ->disabled(fn (Get $get): bool => blank($get('port_id')))
                                            ->placeholder(fn (Get $get): string => blank($get('port_id')) ? 'Pilih pelabuhan terlebih dahulu' : 'Pilih dermaga (opsional)')
                                            ->live(),
                                        Select::make('origin_port_id')
                                            ->label('Pelabuhan Asal')
                                            ->relationship('originPort', 'name')
                                            ->searchable(['name', 'code'])
                                            ->preload()
                                            ->native(false)
                                            ->placeholder('Opsional untuk kedatangan'),
                                        Select::make('destination_port_id')
                                            ->label('Pelabuhan Tujuan')
                                            ->relationship('destinationPort', 'name')
                                            ->searchable(['name', 'code'])
                                            ->preload()
                                            ->native(false)
                                            ->placeholder('Opsional untuk keberangkatan'),
                                        Select::make('shipping_agency_id')
                                            ->label('Agen Pelayaran')
                                            ->relationship('shippingAgency', 'name')
                                            ->searchable(['name', 'code'])
                                            ->preload()
                                            ->native(false)
                                            ->placeholder('Mengikuti agen kapal'),
                                        TextInput::make('voyage_number')
                                            ->label('Nomor Voyage')
                                            ->maxLength(40)
                                            ->placeholder('VOY-2026-001'),
                                        TextInput::make('captain_name')
                                            ->label('Nama Nakhoda')
                                            ->maxLength(120)
                                            ->placeholder('Capt. Ahmad Fauzi'),
                                        TextInput::make('purpose')
                                            ->label('Tujuan Kunjungan')
                                            ->maxLength(150)
                                            ->placeholder('Bongkar muat petikemas')
                                            ->columnSpan(2),
                                    ]),
                                Section::make('Nomor PKK & SPB')
                                    ->columns(2)
                                    ->schema([
                                        Placeholder::make('pkk_info')
                                            ->label('Nomor PKK')
                                            ->content(fn (?VesselMovement $record): string => $record?->reference_number
                                                ? "Nomor PKK: {$record->reference_number}"
                                                : 'Nomor PKK akan dibuat otomatis setelah data disimpan.')
                                            ->columnSpanFull(),
                                        Placeholder::make('spb_info')
                                            ->label('Status Surat Persetujuan Berlayar')
                                            ->content(fn (?VesselMovement $record): string => $record?->spb_number
                                                ? "Nomor SPB: {$record->spb_number} • Status: {$record->status->getLabel()}"
                                                : 'Nomor SPB akan dibuat otomatis setelah data disimpan.')
                                            ->columnSpanFull(),
                                        DatePicker::make('spb_date')
                                            ->label('Tanggal SPB')
                                            ->native(false)
                                            ->displayFormat('d M Y'),
                                    ]),
                            ]),
                        Tab::make('Jadwal & Aktual')
                            ->icon('heroicon-o-calendar-days')
                            ->schema([
                                Section::make('Jadwal Rencana')
                                    ->description('Waktu rencana tiba atau berangkat sesuai pengajuan.')
                                    ->columns(2)
                                    ->schema([
                                        DateTimePicker::make('arrival_at')
                                            ->label('ETA — Rencana Tiba')
                                            ->seconds(false)
                                            ->native(false)
                                            ->displayFormat('d M Y H:i')
                                            ->helperText('Wajib untuk pergerakan kedatangan.'),
                                        DateTimePicker::make('departure_at')
                                            ->label('ETD — Rencana Berangkat')
                                            ->seconds(false)
                                            ->native(false)
                                            ->displayFormat('d M Y H:i')
                                            ->helperText('Wajib untuk pergerakan keberangkatan.'),
                                    ]),
                                Section::make('Realisasi')
                                    ->description('Diisi oleh petugas ketika kapal benar-benar tiba, tambat, atau berangkat.')
                                    ->columns(3)
                                    ->schema([
                                        DateTimePicker::make('actual_arrival_at')
                                            ->label('ATA — Tiba Aktual')
                                            ->seconds(false)
                                            ->native(false)
                                            ->displayFormat('d M Y H:i'),
                                        DateTimePicker::make('berthed_at')
                                            ->label('ATB — Waktu Tambat')
                                            ->seconds(false)
                                            ->native(false)
                                            ->displayFormat('d M Y H:i')
                                            ->afterOrEqual('actual_arrival_at'),
                                        DateTimePicker::make('actual_departure_at')
                                            ->label('ATD — Berangkat Aktual')
                                            ->seconds(false)
                                            ->native(false)
                                            ->displayFormat('d M Y H:i')
                                            ->afterOrEqual('berthed_at'),
                                    ]),
                            ]),
                        Tab::make('Muatan & Awak')
                            ->icon('heroicon-o-user-group')
                            ->schema([
                                Section::make('Awak dan Penumpang')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('crew_count')
                                            ->label('Jumlah ABK')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(9999)
                                            ->default(0)
                                            ->suffix('orang'),
                                        TextInput::make('passenger_count')
                                            ->label('Jumlah Penumpang')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(9999)
                                            ->default(0)
                                            ->suffix('orang'),
                                    ]),
                                Section::make('Muatan')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cargo_tonnage')
                                            ->label('Tonase Muatan')
                                            ->numeric()
                                            ->minValue(0)
                                            ->step('0.01')
                                            ->suffix('GT'),
                                        Textarea::make('cargo_description')
                                            ->label('Deskripsi Muatan')
                                            ->rows(3)
                                            ->maxLength(2000)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Catatan')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make('Catatan Operasional')
                                    ->schema([
                                        Textarea::make('notes')
                                            ->label('Catatan')
                                            ->rows(6)
                                            ->maxLength(3000)
                                            ->placeholder('Informasi tambahan terkait pergerakan kapal...'),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
