<?php

namespace App\Filament\Resources\Ports\Schemas;

use App\Enums\PortType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PortForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Pelabuhan')
                    ->description('Data utama pelabuhan yang digunakan pada seluruh modul SIMKPL.')
                    ->icon('heroicon-o-building-office-2')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Pelabuhan')
                            ->required()
                            ->maxLength(15)
                            ->unique(ignoreRecord: true)
                            ->placeholder('TJP')
                            ->helperText('Kode unik 3–15 karakter, digunakan pada penomoran SPB.')
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->prefixIcon('heroicon-o-hashtag'),
                        TextInput::make('name')
                            ->label('Nama Pelabuhan')
                            ->required()
                            ->maxLength(150)
                            ->placeholder('Pelabuhan Tanjung Priok'),
                        Select::make('type')
                            ->label('Jenis Pelabuhan')
                            ->options(PortType::class)
                            ->default(PortType::PublicPort->value)
                            ->required()
                            ->native(false)
                            ->searchable(),
                        Toggle::make('is_active')
                            ->label('Pelabuhan Aktif')
                            ->helperText('Pelabuhan nonaktif tidak muncul pada pilihan pergerakan baru.')
                            ->default(true),
                        TextInput::make('city')
                            ->label('Kota/Kabupaten')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('Jakarta Utara'),
                        TextInput::make('province')
                            ->label('Provinsi')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('DKI Jakarta'),
                        TextInput::make('latitude')
                            ->label('Lintang')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->step('0.0000001')
                            ->placeholder('-6.1045000')
                            ->suffix('°'),
                        TextInput::make('longitude')
                            ->label('Bujur')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180)
                            ->step('0.0000001')
                            ->placeholder('106.8864000')
                            ->suffix('°'),
                        TextInput::make('phone')
                            ->label('Telepon')
                            ->tel()
                            ->maxLength(30)
                            ->prefixIcon('heroicon-o-phone'),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(150)
                            ->prefixIcon('heroicon-o-envelope'),
                        Textarea::make('address')
                            ->label('Alamat Kantor')
                            ->rows(3)
                            ->columnSpanFull()
                            ->maxLength(1000),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull()
                            ->maxLength(2000)
                            ->helperText('Informasi tambahan mengenai fasilitas atau karakteristik pelabuhan.'),
                    ]),
            ]);
    }
}
