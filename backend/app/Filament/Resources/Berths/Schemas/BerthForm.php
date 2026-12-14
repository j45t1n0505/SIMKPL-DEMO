<?php

namespace App\Filament\Resources\Berths\Schemas;

use App\Enums\BerthType;
use App\Models\Port;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BerthForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dermaga')
                    ->description('Dermaga harus terhubung dengan pelabuhan induk.')
                    ->icon('heroicon-o-rectangle-stack')
                    ->columns(2)
                    ->schema([
                        Select::make('port_id')
                            ->label('Pelabuhan')
                            ->relationship('port', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Port $record): string => $record->display_name)
                            ->searchable(['name', 'code'])
                            ->preload()
                            ->required()
                            ->native(false),
                        TextInput::make('code')
                            ->label('Kode Dermaga')
                            ->required()
                            ->maxLength(25)
                            ->unique(ignoreRecord: true)
                            ->placeholder('TJP-01')
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->prefixIcon('heroicon-o-hashtag'),
                        TextInput::make('name')
                            ->label('Nama Dermaga')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('Dermaga Utara 01'),
                        Select::make('type')
                            ->label('Jenis Dermaga')
                            ->options(BerthType::class)
                            ->default(BerthType::Pier->value)
                            ->required()
                            ->native(false),
                        Toggle::make('is_active')
                            ->label('Dermaga Aktif')
                            ->default(true),
                    ]),
                Section::make('Spesifikasi Teknis')
                    ->description('Kapasitas dan dimensi dermaga untuk keperluan keselamatan pelayaran.')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->columns(3)
                    ->schema([
                        TextInput::make('length_m')
                            ->label('Panjang')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(99999)
                            ->step('0.01')
                            ->suffix('m'),
                        TextInput::make('depth_m')
                            ->label('Kedalaman')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(9999)
                            ->step('0.01')
                            ->suffix('m'),
                        TextInput::make('capacity_gt')
                            ->label('Kapasitas')
                            ->numeric()
                            ->minValue(0)
                            ->step(1)
                            ->suffix('GT'),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull()
                            ->maxLength(2000),
                    ]),
            ]);
    }
}
