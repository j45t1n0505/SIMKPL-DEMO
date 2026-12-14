<?php

namespace Database\Seeders;

use App\Enums\PortType;
use App\Models\Port;
use Illuminate\Database\Seeder;

class PortSeeder extends Seeder
{
    public function run(): void
    {
        $ports = [
            [
                'code' => 'TJP',
                'name' => 'Pelabuhan Tanjung Priok',
                'city' => 'Jakarta Utara',
                'province' => 'DKI Jakarta',
                'type' => PortType::PublicPort->value,
                'latitude' => -6.1045000,
                'longitude' => 106.8864000,
                'address' => 'Jl. Raya Pelabuhan No. 9, Tanjung Priok, Jakarta Utara 14310',
                'phone' => '021-4301080',
                'email' => 'info@tanjungpriok.co.id',
                'description' => 'Pelabuhan utama Indonesia yang melayani petikemas internasional, curah, dan penumpang.',
            ],
            [
                'code' => 'TPS',
                'name' => 'Pelabuhan Tanjung Perak',
                'city' => 'Surabaya',
                'province' => 'Jawa Timur',
                'type' => PortType::PublicPort->value,
                'latitude' => -7.2050000,
                'longitude' => 112.7350000,
                'address' => 'Jl. Perak Timur No. 610, Pabean Cantian, Surabaya 60165',
                'phone' => '031-3292201',
                'email' => 'info@tanjungperak.co.id',
                'description' => 'Pintu gerbang perdagangan Indonesia Timur dengan terminal petikemas dan dermaga curah.',
            ],
            [
                'code' => 'BTH',
                'name' => 'Pelabuhan Batam',
                'city' => 'Batam',
                'province' => 'Kepulauan Riau',
                'type' => PortType::PublicPort->value,
                'latitude' => 1.1210000,
                'longitude' => 104.0310000,
                'address' => 'Jl. Pelabuhan Batu Ampar, Kabil, Batam 29467',
                'phone' => '0778-424111',
                'email' => 'info@batamport.co.id',
                'description' => 'Pelabuhan internasional di kawasan FTZ Batam yang melayani kapal niaga dan penumpang.',
            ],
            [
                'code' => 'MKS',
                'name' => 'Pelabuhan Makassar',
                'city' => 'Makassar',
                'province' => 'Sulawesi Selatan',
                'type' => PortType::PublicPort->value,
                'latitude' => -5.1330000,
                'longitude' => 119.4050000,
                'address' => 'Jl. Nusantara No. 328, Makassar 90173',
                'phone' => '0411-3621400',
                'email' => 'info@makassarport.co.id',
                'description' => 'Pelabuhan hub Indonesia Timur yang melayani penumpang dan barang antarpulau.',
            ],
            [
                'code' => 'SMG',
                'name' => 'Pelabuhan Tanjung Emas',
                'city' => 'Semarang',
                'province' => 'Jawa Tengah',
                'type' => PortType::PublicPort->value,
                'latitude' => -6.9440000,
                'longitude' => 110.4230000,
                'address' => 'Jl. Yos Sudarso No. 6, Tanjung Emas, Semarang 50174',
                'phone' => '024-3541441',
                'email' => 'info@tanjungemas.co.id',
                'description' => 'Pelabuhan regional Jawa Tengah dengan terminal petikemas, curah, dan penumpang.',
            ],
            [
                'code' => 'BPN',
                'name' => 'Pelabuhan Balikpapan',
                'city' => 'Balikpapan',
                'province' => 'Kalimantan Timur',
                'type' => PortType::SpecialPort->value,
                'latitude' => -1.2670000,
                'longitude' => 116.8280000,
                'address' => 'Jl. Pelabuhan Semayang, Balikpapan 76113',
                'phone' => '0542-421456',
                'email' => 'info@balikpapanport.co.id',
                'description' => 'Pelabuhan khusus pelayaran rakyat dan logistik kawasan Kalimantan Timur.',
            ],
        ];

        foreach ($ports as $port) {
            Port::query()->updateOrCreate(
                ['code' => $port['code']],
                $port + ['is_active' => true],
            );
        }
    }
}
