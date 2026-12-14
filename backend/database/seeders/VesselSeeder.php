<?php

namespace Database\Seeders;

use App\Enums\VesselType;
use App\Models\ShippingAgency;
use App\Models\Vessel;
use Illuminate\Database\Seeder;

class VesselSeeder extends Seeder
{
    public function run(): void
    {
        $agencies = ShippingAgency::query()->pluck('id', 'code');

        $vessels = [
            [
                'agency' => 'AGN-SAMUDERA', 'name' => 'KM Nusantara Jaya', 'type' => VesselType::Container->value,
                'registration_number' => 'REG-2026-001', 'imo_number' => 'IMO 9123456', 'mmsi' => '525100001', 'call_sign' => 'YDAJ2',
                'gross_tonnage' => 12500.00, 'net_tonnage' => 6200.00, 'length_overall' => 145.80, 'breadth' => 22.50, 'depth' => 11.20,
                'year_built' => 2012, 'owner_name' => 'PT Samudera Indonesia', 'master_name' => 'Capt. Ahmad Fauzi',
                'notes' => 'Kapal petikemas dengan rute Jakarta-Surabaya-Makassar.',
            ],
            [
                'agency' => 'AGN-MERATUS', 'name' => 'KM Bahari Sejahtera', 'type' => VesselType::Cargo->value,
                'registration_number' => 'REG-2026-002', 'imo_number' => 'IMO 9234567', 'mmsi' => '525100002', 'call_sign' => 'YDBK3',
                'gross_tonnage' => 8600.00, 'net_tonnage' => 4100.00, 'length_overall' => 118.00, 'breadth' => 19.00, 'depth' => 9.40,
                'year_built' => 2009, 'owner_name' => 'PT Meratus Line', 'master_name' => 'Capt. Budi Santoso',
                'notes' => 'Kapal kargo umum untuk angkutan semen dan bahan bangunan.',
            ],
            [
                'agency' => 'AGN-SAMUDERA', 'name' => 'KM Samudera Raya', 'type' => VesselType::Container->value,
                'registration_number' => 'REG-2026-003', 'imo_number' => 'IMO 9345678', 'mmsi' => '525100003', 'call_sign' => 'YDCR4',
                'gross_tonnage' => 15750.00, 'net_tonnage' => 7800.00, 'length_overall' => 162.00, 'breadth' => 25.60, 'depth' => 12.00,
                'year_built' => 2015, 'owner_name' => 'PT Samudera Indonesia', 'master_name' => 'Capt. Dedi Kurniawan',
                'notes' => 'Kapal petikemas besar dengan kapasitas 1.200 TEUs.',
            ],
            [
                'agency' => 'AGN-MERATUS', 'name' => 'KM Meratus Kalimantan', 'type' => VesselType::Container->value,
                'registration_number' => 'REG-2026-004', 'imo_number' => 'IMO 9456789', 'mmsi' => '525100004', 'call_sign' => 'YDDS5',
                'gross_tonnage' => 11200.00, 'net_tonnage' => 5500.00, 'length_overall' => 138.00, 'breadth' => 21.80, 'depth' => 10.80,
                'year_built' => 2011, 'owner_name' => 'PT Meratus Line', 'master_name' => 'Capt. Eko Prasetyo',
                'notes' => 'Kapal petikemas yang melayani rute Surabaya-Banjarmasin-Balikpapan.',
            ],
            [
                'agency' => 'AGN-MERATUS', 'name' => 'KM Meratus Batam', 'type' => VesselType::Cargo->value,
                'registration_number' => 'REG-2026-005', 'imo_number' => 'IMO 9567890', 'mmsi' => '525100005', 'call_sign' => 'YDET6',
                'gross_tonnage' => 6400.00, 'net_tonnage' => 3100.00, 'length_overall' => 102.00, 'breadth' => 17.20, 'depth' => 8.60,
                'year_built' => 2007, 'owner_name' => 'PT Meratus Line', 'master_name' => 'Capt. Fajar Nugroho',
                'notes' => 'Kapal kargo umum untuk distribusi barang ke kawasan Batam.',
            ],
            [
                'agency' => 'AGN-TEMAS', 'name' => 'KM Tempuran Emas 1', 'type' => VesselType::Tanker->value,
                'registration_number' => 'REG-2026-006', 'imo_number' => 'IMO 9678901', 'mmsi' => '525100006', 'call_sign' => 'YDFU7',
                'gross_tonnage' => 18900.00, 'net_tonnage' => 9400.00, 'length_overall' => 170.00, 'breadth' => 27.00, 'depth' => 13.50,
                'year_built' => 2016, 'owner_name' => 'PT Tempuran Emas', 'master_name' => 'Capt. Gunawan Wibisono',
                'notes' => 'Kapal tanker produk minyak dengan tangki berlapis ganda.',
            ],
            [
                'agency' => 'AGN-SPIL', 'name' => 'KM SPIL Nusantara', 'type' => VesselType::Cargo->value,
                'registration_number' => 'REG-2026-007', 'imo_number' => 'IMO 9789012', 'mmsi' => '525100007', 'call_sign' => 'YDGV8',
                'gross_tonnage' => 9800.00, 'net_tonnage' => 4800.00, 'length_overall' => 125.00, 'breadth' => 20.00, 'depth' => 9.80,
                'year_built' => 2013, 'owner_name' => 'PT Salam Pacific Indonesia Lines', 'master_name' => 'Capt. Hendra Wijaya',
                'notes' => 'Kapal kargo antarpulau dengan rute Surabaya-Makassar.',
            ],
            [
                'agency' => 'AGN-SPIL', 'name' => 'KM SPIL Sulawesi', 'type' => VesselType::Container->value,
                'registration_number' => 'REG-2026-008', 'imo_number' => 'IMO 9890123', 'mmsi' => '525100008', 'call_sign' => 'YDHW9',
                'gross_tonnage' => 13400.00, 'net_tonnage' => 6700.00, 'length_overall' => 148.00, 'breadth' => 23.40, 'depth' => 11.50,
                'year_built' => 2017, 'owner_name' => 'PT Salam Pacific Indonesia Lines', 'master_name' => 'Capt. Irfan Maulana',
                'notes' => 'Kapal petikemas dengan layanan reguler Indonesia Timur.',
            ],
            [
                'agency' => 'AGN-PELNI', 'name' => 'KM Pelni Kelud', 'type' => VesselType::Passenger->value,
                'registration_number' => 'REG-2026-009', 'imo_number' => 'IMO 9901234', 'mmsi' => '525100009', 'call_sign' => 'YDIX2',
                'gross_tonnage' => 14600.00, 'net_tonnage' => 7300.00, 'length_overall' => 146.00, 'breadth' => 23.00, 'depth' => 12.80,
                'year_built' => 1998, 'owner_name' => 'PT Pelayaran Nasional Indonesia', 'master_name' => 'Capt. Joko Susilo',
                'notes' => 'Kapal penumpang dengan kapasitas 1.800 penumpang.',
            ],
            [
                'agency' => 'AGN-PELNI', 'name' => 'KM Pelni Lambelu', 'type' => VesselType::Passenger->value,
                'registration_number' => 'REG-2026-010', 'imo_number' => 'IMO 9012345', 'mmsi' => '525100010', 'call_sign' => 'YDJY3',
                'gross_tonnage' => 14800.00, 'net_tonnage' => 7400.00, 'length_overall' => 147.00, 'breadth' => 23.20, 'depth' => 12.90,
                'year_built' => 1997, 'owner_name' => 'PT Pelayaran Nasional Indonesia', 'master_name' => 'Capt. Kurniawan Adi',
                'notes' => 'Kapal penumpang perintis dengan fasilitas kelas ekonomi dan eksekutif.',
            ],
            [
                'agency' => 'AGN-PELNI', 'name' => 'KM Bukit Siguntang', 'type' => VesselType::Passenger->value,
                'registration_number' => 'REG-2026-011', 'imo_number' => 'IMO 9123400', 'mmsi' => '525100011', 'call_sign' => 'YDKZ4',
                'gross_tonnage' => 15200.00, 'net_tonnage' => 7600.00, 'length_overall' => 150.00, 'breadth' => 23.60, 'depth' => 13.00,
                'year_built' => 2000, 'owner_name' => 'PT Pelayaran Nasional Indonesia', 'master_name' => 'Capt. Lukman Hakim',
                'notes' => 'Kapal penumpang yang melayani rute Jakarta-Makassar-Baubau.',
            ],
            [
                'agency' => 'AGN-SAMUDERA', 'name' => 'KM Tanjung Priok Express', 'type' => VesselType::Ferry->value,
                'registration_number' => 'REG-2026-012', 'imo_number' => 'IMO 9234500', 'mmsi' => '525100012', 'call_sign' => 'YDLA5',
                'gross_tonnage' => 7200.00, 'net_tonnage' => 3600.00, 'length_overall' => 112.00, 'breadth' => 20.00, 'depth' => 8.50,
                'year_built' => 2014, 'owner_name' => 'PT Samudera Indonesia', 'master_name' => 'Capt. M. Rizki',
                'notes' => 'Kapal feri penumpang dan kendaraan rute Merak-Bakauheni.',
            ],
            [
                'agency' => 'AGN-TEMAS', 'name' => 'KM Selat Sunda', 'type' => VesselType::Ferry->value,
                'registration_number' => 'REG-2026-013', 'imo_number' => 'IMO 9345600', 'mmsi' => '525100013', 'call_sign' => 'YDMB6',
                'gross_tonnage' => 6800.00, 'net_tonnage' => 3400.00, 'length_overall' => 108.00, 'breadth' => 19.50, 'depth' => 8.20,
                'year_built' => 2010, 'owner_name' => 'PT Tempuran Emas', 'master_name' => 'Capt. Nanang Suryana',
                'notes' => 'Kapal feri penumpang dengan lintas penyeberangan Selat Sunda.',
            ],
            [
                'agency' => 'AGN-MERATUS', 'name' => 'KM Bahari Mulia', 'type' => VesselType::Tanker->value,
                'registration_number' => 'REG-2026-014', 'imo_number' => 'IMO 9456700', 'mmsi' => '525100014', 'call_sign' => 'YDNC7',
                'gross_tonnage' => 21500.00, 'net_tonnage' => 10700.00, 'length_overall' => 178.00, 'breadth' => 28.20, 'depth' => 14.00,
                'year_built' => 2018, 'owner_name' => 'PT Meratus Line', 'master_name' => 'Capt. Oki Setiawan',
                'notes' => 'Kapal tanker kimia dengan sistem pemuatan tertutup.',
            ],
            [
                'agency' => 'AGN-SPIL', 'name' => 'KM Nusantara Sejahtera', 'type' => VesselType::Cargo->value,
                'registration_number' => 'REG-2026-015', 'imo_number' => 'IMO 9567800', 'mmsi' => '525100015', 'call_sign' => 'YDOD8',
                'gross_tonnage' => 10900.00, 'net_tonnage' => 5400.00, 'length_overall' => 132.00, 'breadth' => 21.00, 'depth' => 10.20,
                'year_built' => 2015, 'owner_name' => 'PT Salam Pacific Indonesia Lines', 'master_name' => 'Capt. Putra Ardhana',
                'notes' => 'Kapal kargo umum dengan layanan penghubung pelabuhan utama.',
            ],
        ];

        foreach ($vessels as $vessel) {
            Vessel::query()->updateOrCreate(
                ['registration_number' => $vessel['registration_number']],
                [
                    'shipping_agency_id' => $agencies[$vessel['agency']],
                    'name' => $vessel['name'],
                    'imo_number' => $vessel['imo_number'],
                    'mmsi' => $vessel['mmsi'],
                    'call_sign' => $vessel['call_sign'],
                    'flag' => 'Indonesia',
                    'type' => $vessel['type'],
                    'gross_tonnage' => $vessel['gross_tonnage'],
                    'net_tonnage' => $vessel['net_tonnage'],
                    'length_overall' => $vessel['length_overall'],
                    'breadth' => $vessel['breadth'],
                    'depth' => $vessel['depth'],
                    'year_built' => $vessel['year_built'],
                    'owner_name' => $vessel['owner_name'],
                    'master_name' => $vessel['master_name'],
                    'is_active' => true,
                    'notes' => $vessel['notes'],
                ],
            );
        }
    }
}
