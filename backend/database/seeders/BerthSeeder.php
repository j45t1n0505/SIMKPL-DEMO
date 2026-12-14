<?php

namespace Database\Seeders;

use App\Enums\BerthType;
use App\Models\Berth;
use App\Models\Port;
use Illuminate\Database\Seeder;

class BerthSeeder extends Seeder
{
    public function run(): void
    {
        $ports = Port::query()->pluck('id', 'code');

        $berths = [
            [
                'port' => 'TJP',
                'code' => 'TJP-01',
                'name' => 'Dermaga Utara 01',
                'type' => BerthType::Pier->value,
                'length_m' => 320.00,
                'depth_m' => 12.50,
                'capacity_gt' => 60000,
                'notes' => 'Dermaga multiguna dengan fasilitas bongkar muat petikemas.',
            ],
            [
                'port' => 'TJP',
                'code' => 'TJP-02',
                'name' => 'Terminal Petikemas 03',
                'type' => BerthType::Terminal->value,
                'length_m' => 380.00,
                'depth_m' => 14.00,
                'capacity_gt' => 85000,
                'notes' => 'Terminal petikemas otomatis dengan empat unit ship-to-shore crane.',
            ],
            [
                'port' => 'TPS',
                'code' => 'TPS-01',
                'name' => 'Dermaga Jamrud Utara',
                'type' => BerthType::Pier->value,
                'length_m' => 290.00,
                'depth_m' => 11.00,
                'capacity_gt' => 45000,
                'notes' => 'Dermaga curah dan general cargo sisi utara Pelabuhan Tanjung Perak.',
            ],
            [
                'port' => 'TPS',
                'code' => 'TPS-02',
                'name' => 'Terminal Petikemas Surabaya',
                'type' => BerthType::Terminal->value,
                'length_m' => 410.00,
                'depth_m' => 13.50,
                'capacity_gt' => 90000,
                'notes' => 'Terminal petikemas dengan kapasitas tambat kapal panamax.',
            ],
            [
                'port' => 'BTH',
                'code' => 'BTH-01',
                'name' => 'Dermaga Batu Ampar',
                'type' => BerthType::Pier->value,
                'length_m' => 260.00,
                'depth_m' => 10.00,
                'capacity_gt' => 40000,
                'notes' => 'Dermaga niaga internasional kawasan Batu Ampar.',
            ],
            [
                'port' => 'BTH',
                'code' => 'BTH-02',
                'name' => 'Terminal Feri Batam',
                'type' => BerthType::Terminal->value,
                'length_m' => 180.00,
                'depth_m' => 6.50,
                'capacity_gt' => 15000,
                'notes' => 'Terminal penumpang feri internasional Batam-Singapore.',
            ],
            [
                'port' => 'MKS',
                'code' => 'MKS-01',
                'name' => 'Dermaga Soekarno',
                'type' => BerthType::Pier->value,
                'length_m' => 300.00,
                'depth_m' => 11.50,
                'capacity_gt' => 50000,
                'notes' => 'Dermaga penumpang dan general cargo Pelabuhan Makassar.',
            ],
            [
                'port' => 'MKS',
                'code' => 'MKS-02',
                'name' => 'Terminal Petikemas Makassar',
                'type' => BerthType::Terminal->value,
                'length_m' => 350.00,
                'depth_m' => 12.00,
                'capacity_gt' => 70000,
                'notes' => 'Terminal petikemas terpadu untuk kawasan Indonesia Timur.',
            ],
            [
                'port' => 'SMG',
                'code' => 'SMG-01',
                'name' => 'Dermaga Tanjung Emas',
                'type' => BerthType::Pier->value,
                'length_m' => 240.00,
                'depth_m' => 9.50,
                'capacity_gt' => 35000,
                'notes' => 'Dermaga curah kering dan general cargo.',
            ],
            [
                'port' => 'SMG',
                'code' => 'SMG-02',
                'name' => 'Terminal Penumpang Tanjung Emas',
                'type' => BerthType::Terminal->value,
                'length_m' => 160.00,
                'depth_m' => 7.00,
                'capacity_gt' => 12000,
                'notes' => 'Terminal penumpang kapal domestik dan feri.',
            ],
            [
                'port' => 'BPN',
                'code' => 'BPN-01',
                'name' => 'Dermaga Semayang',
                'type' => BerthType::Mooring->value,
                'length_m' => 200.00,
                'depth_m' => 8.00,
                'capacity_gt' => 25000,
                'notes' => 'Dermaga pelayaran rakyat dan logistik kawasan Balikpapan.',
            ],
            [
                'port' => 'BPN',
                'code' => 'BPN-02',
                'name' => 'Terminal Petikemas Kariangau',
                'type' => BerthType::Terminal->value,
                'length_m' => 330.00,
                'depth_m' => 12.50,
                'capacity_gt' => 65000,
                'notes' => 'Terminal petikemas pendukung kawasan industri Kariangau.',
            ],
        ];

        foreach ($berths as $berth) {
            Berth::query()->updateOrCreate(
                ['code' => $berth['code']],
                [
                    'port_id' => $ports[$berth['port']],
                    'name' => $berth['name'],
                    'type' => $berth['type'],
                    'length_m' => $berth['length_m'],
                    'depth_m' => $berth['depth_m'],
                    'capacity_gt' => $berth['capacity_gt'],
                    'is_active' => true,
                    'notes' => $berth['notes'],
                ],
            );
        }
    }
}
