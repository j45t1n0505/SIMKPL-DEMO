<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil Pengguna')
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('username')
                            ->label('Nama Pengguna')
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->placeholder('petugas.pelabuhan')
                            ->prefixIcon('heroicon-o-at-symbol'),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->prefixIcon('heroicon-o-envelope'),
                        TextInput::make('phone')
                            ->label('Telepon')
                            ->tel()
                            ->maxLength(30)
                            ->prefixIcon('heroicon-o-phone'),
                        TextInput::make('job_title')
                            ->label('Jabatan')
                            ->maxLength(100)
                            ->placeholder('Petugas VTS'),
                        Toggle::make('is_active')
                            ->label('Akun Aktif')
                            ->default(true),
                        Select::make('roles')
                            ->label('Peran')
                            ->relationship('roles', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Role $record): string => ucfirst($record->name))
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->required()
                            ->native(false)
                            ->helperText('Admin: akses penuh. Petugas: operasional. Pengguna: portal baca-saja.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Keamanan')
                    ->icon('heroicon-o-lock-closed')
                    ->columns(2)
                    ->schema([
                        TextInput::make('password')
                            ->label('Kata Sandi')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->maxLength(255)
                            ->helperText('Biarkan kosong saat mengubah data untuk mempertahankan kata sandi lama.'),
                    ]),
            ]);
    }
}
