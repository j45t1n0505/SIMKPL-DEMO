<?php

namespace Database\Seeders;

use App\Models\ShippingAgency;
use Illuminate\Database\Seeder;

class ShippingAgencySeeder extends Seeder
{
    public function run(): void
    {
        $agencies = [
            [
                'code' => 'AGN-SAMUDERA',
                'name' => 'PT Samudera Indonesia',
                'npwp' => '01.234.567.8-091.000',
                'address' => 'Jl. Kali Besar Barat No. 8, Jakarta Barat 11230',
                'city' => 'Jakarta',
                'province' => 'DKI Jakarta',
                'phone' => '021-6921000',
                'email' => 'agency@samudera.co.id',
                'contact_person' => 'Rina Kartika',
                'notes' => 'Agen umum kapal petikemas dan kargo internasional.',
            ],
            [
                'code' => 'AGN-MERATUS',
                'name' => 'PT Meratus Line',
                'npwp' => '02.345.678.9-092.000',
                'address' => 'Jl. Taman Bungkul No. 1, Surabaya 60241',
                'city' => 'Surabaya',
                'province' => 'Jawa Timur',
                'phone' => '031-5678900',
                'email' => 'agency@meratus.co.id',
                'contact_person' => 'Agus Setiawan',
                'notes' => 'Agen pelayaran domestik dengan rute Indonesia Timur.',
            ],
            [
                'code' => 'AGN-TEMAS',
                'name' => 'PT Tempuran Emas',
                'npwp' => '03.456.789.0-093.000',
                'address' => 'Jl. Raya Pelabuhan No. 45, Jakarta Utara 14310',
                'city' => 'Jakarta',
                'province' => 'DKI Jakarta',
                'phone' => '021-4390123',
                'email' => 'agency@tempuranemas.co.id',
                'contact_person' => 'Dwi Handoko',
                'notes' => 'Agen kapal tanker dan angkutan bahan bakar cair.',
            ],
            [
                'code' => 'AGN-SPIL',
                'name' => 'PT Salam Pacific Indonesia Lines',
                'npwp' => '04.567.890.1-094.000',
                'address' => 'Jl. Perak Barat No. 99, Surabaya 60165',
                'city' => 'Surabaya',
                'province' => 'Jawa Timur',
                'phone' => '031-3298000',
                'email' => 'agency@spil.co.id',
                'contact_person' => 'Yusuf Maulana',
                'notes' => 'Agen pelayaran petikemas dan kargo antarpulau.',
            ],
            [
                'code' => 'AGN-PELNI',
                'name' => 'PT Pelayaran Nasional Indonesia',
                'npwp' => '05.678.901.2-095.000',
                'address' => 'Jl. Gajah Mada No. 14, Jakarta Pusat 10130',
                'city' => 'Jakarta',
                'province' => 'DKI Jakarta',
                'phone' => '021-162',
                'email' => 'agency@pelni.co.id',
                'contact_person' => 'Sri Wahyuni',
                'notes' => 'Agen kapal penumpang dan perintis nasional.',
            ],
        ];

        foreach ($agencies as $agency) {
            ShippingAgency::query()->updateOrCreate(
                ['code' => $agency['code']],
                $agency + ['is_active' => true],
            );
        }
    }
}
