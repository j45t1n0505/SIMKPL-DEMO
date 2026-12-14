<?php

namespace App\Filament\Resources\ShippingAgencies\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShippingAgencyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Perusahaan')
                    ->icon('heroicon-o-building-storefront')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Agen')
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->placeholder('AGN-001')
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->prefixIcon('heroicon-o-hashtag'),
                        TextInput::make('name')
                            ->label('Nama Perusahaan')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('npwp')
                            ->label('NPWP')
                            ->maxLength(30)
                            ->placeholder('00.000.000.0-000.000')
                            ->prefixIcon('heroicon-o-identification'),
                        Toggle::make('is_active')
                            ->label('Agen Aktif')
                            ->default(true),
                        TextInput::make('contact_person')
                            ->label('Nama Kontak')
                            ->maxLength(100)
                            ->prefixIcon('heroicon-o-user'),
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
                        TextInput::make('city')
                            ->label('Kota/Kabupaten')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('province')
                            ->label('Provinsi')
                            ->required()
                            ->maxLength(100),
                        Textarea::make('address')
                            ->label('Alamat')
                            ->rows(3)
                            ->columnSpanFull()
                            ->maxLength(1000),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull()
                            ->maxLength(2000),
                    ]),
            ]);
    }
}
