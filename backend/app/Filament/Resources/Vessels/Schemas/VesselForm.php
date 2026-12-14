<?php

namespace App\Filament\Resources\Vessels\Schemas;

use App\Enums\VesselType;
use App\Models\ShippingAgency;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VesselForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Kapal')
                    ->description('Data registrasi kapal sesuai dokumen kebangsaan dan agen pelayaran penanggung jawab.')
                    ->icon('heroicon-o-paper-airplane')
                    ->columns(3)
                    ->schema([
                        Select::make('shipping_agency_id')
                            ->label('Agen Pelayaran')
                            ->relationship('shippingAgency', 'name')
                            ->getOptionLabelFromRecordUsing(fn (ShippingAgency $record): string => $record->display_name)
                            ->searchable(['name', 'code'])
                            ->preload()
                            ->required()
                            ->native(false)
                            ->columnSpan(2),
                        Toggle::make('is_active')
                            ->label('Kapal Aktif')
                            ->default(true),
                        TextInput::make('name')
                            ->label('Nama Kapal')
                            ->required()
                            ->maxLength(150)
                            ->placeholder('KM Nusantara Jaya')
                            ->columnSpan(2),
                        Select::make('type')
                            ->label('Jenis Kapal')
                            ->options(VesselType::class)
                            ->default(VesselType::Cargo->value)
                            ->required()
                            ->native(false),
                        TextInput::make('flag')
                            ->label('Bendera')
                            ->required()
                            ->default('Indonesia')
                            ->maxLength(60),
                        TextInput::make('registration_number')
                            ->label('Nomor Registrasi')
                            ->maxLength(40)
                            ->unique(ignoreRecord: true)
                            ->placeholder('REG-2026-001'),
                        TextInput::make('imo_number')
                            ->label('Nomor IMO')
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->placeholder('IMO 9123456')
                            ->helperText('Nomor unik kapal sesuai konvensi IMO.'),
                        TextInput::make('mmsi')
                            ->label('MMSI')
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->placeholder('525123456'),
                        TextInput::make('call_sign')
                            ->label('Call Sign')
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->placeholder('YDAB2')
                            ->extraInputAttributes(['style' => 'text-transform: uppercase']),
                    ]),
                Section::make('Dimensi dan Tonase')
                    ->icon('heroicon-o-scale')
                    ->columns(3)
                    ->schema([
                        TextInput::make('gross_tonnage')->label('Gross Tonnage (GT)')->numeric()->minValue(0)->step('0.01')->suffix('GT'),
                        TextInput::make('net_tonnage')->label('Net Tonnage (NT)')->numeric()->minValue(0)->step('0.01')->suffix('NT'),
                        TextInput::make('year_built')->label('Tahun Pembuatan')->numeric()->minValue(1900)->maxValue((int) now()->addYear()->year)->step(1),
                        TextInput::make('length_overall')->label('Length Overall (LOA)')->numeric()->minValue(0)->step('0.01')->suffix('m'),
                        TextInput::make('breadth')->label('Breadth')->numeric()->minValue(0)->step('0.01')->suffix('m'),
                        TextInput::make('depth')->label('Depth')->numeric()->minValue(0)->step('0.01')->suffix('m'),
                    ]),
                Section::make('Kepemilikan dan Nakhoda')
                    ->icon('heroicon-o-user-group')
                    ->columns(2)
                    ->schema([
                        TextInput::make('owner_name')->label('Nama Pemilik')->maxLength(150)->placeholder('PT Pelayaran Nusantara'),
                        TextInput::make('master_name')->label('Nama Nakhoda')->maxLength(120)->placeholder('Capt. Ahmad Fauzi'),
                        Textarea::make('notes')->label('Catatan')->rows(3)->columnSpanFull()->maxLength(2000),
                    ]),
            ]);
    }
}
