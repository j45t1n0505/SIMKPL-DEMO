<?php

namespace App\Filament\Portal\Resources\Berths\Schemas;

use App\Filament\Portal\Resources\Ports\PortResource;
use App\Filament\Portal\Resources\Vessels\VesselResource;
use App\Models\Berth;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BerthInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil Dermaga')
                    ->icon('heroicon-o-rectangle-stack')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('code')->label('Kode')->badge()->color('info')->copyable(),
                        TextEntry::make('name')->label('Nama Dermaga')->weight('bold')->size('lg'),
                        TextEntry::make('type')->label('Jenis')->badge(),
                        TextEntry::make('port.name')
                            ->label('Pelabuhan')
                            ->url(fn (Berth $record): string => PortResource::getUrl('view', ['record' => $record->port_id]))
                            ->color('info'),
                        TextEntry::make('port.city')->label('Kota'),
                        TextEntry::make('is_active')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('length_m')->label('Panjang')->numeric(decimalPlaces: 2)->suffix(' m')->placeholder('-'),
                        TextEntry::make('depth_m')->label('Kedalaman')->numeric(decimalPlaces: 2)->suffix(' m')->placeholder('-'),
                        TextEntry::make('capacity_gt')->label('Kapasitas')->numeric()->suffix(' GT')->placeholder('-'),
                        TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                    ]),
                Section::make('Riwayat Pergerakan')
                    ->icon('heroicon-o-arrow-path')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('movements')
                            ->hiddenLabel()
                            ->placeholder('Belum ada pergerakan kapal di dermaga ini.')
                            ->columns(5)
                            ->schema([
                                TextEntry::make('spb_number')->label('SPB')->badge()->color('info'),
                                TextEntry::make('vessel.name')
                                    ->label('Kapal')
                                    ->weight('semibold')
                                    ->url(fn ($record): string => VesselResource::getUrl('view', ['record' => $record->vessel_id])),
                                TextEntry::make('movement_type')->label('Jenis')->badge(),
                                TextEntry::make('status')->label('Status')->badge(),
                                TextEntry::make('schedule')->label('Jadwal')->placeholder('-'),
                            ]),
                    ]),
            ]);
    }
}
