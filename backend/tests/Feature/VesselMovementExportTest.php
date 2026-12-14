<?php

namespace Tests\Feature;

use App\Enums\MovementStatus;
use App\Exports\VesselMovementExport;
use App\Models\Port;
use App\Models\ShippingAgency;
use App\Models\Vessel;
use App\Models\VesselMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class VesselMovementExportTest extends TestCase
{
    use RefreshDatabase;

    private int $movementSequence = 0;

    public function test_export_defines_the_eighteen_required_columns(): void
    {
        $headings = VesselMovementExport::HEADINGS;

        $this->assertCount(18, $headings);
        $this->assertSame(
            [
                'No. PKK',
                'Nama Kapal',
                'IMO',
                'Bendera',
                'Agen Pelayaran',
                'Dermaga',
                'Pelabuhan Asal',
                'Pelabuhan Tujuan',
                'ETA',
                'ATA',
                'ATB',
                'ETD',
                'ATD',
                'Durasi Sandar (Jam)',
                'Jenis Kargo',
                'Tonase',
                'Status',
                'No. SPB',
            ],
            $headings,
        );
    }

    public function test_export_workbook_contains_the_report_header_filter_summary_and_eighteen_columns(): void
    {
        $movement = $this->createMovement();

        $export = new VesselMovementExport(
            VesselMovement::query()->whereKey($movement->id),
            'Status: Disetujui • Pelabuhan: Pelabuhan Uji',
            'Administrator SIMKPL',
        );

        $worksheet = $this->exportToWorksheet($export);

        $this->assertSame('Laporan Pergerakan Kapal', $worksheet->getTitle());
        $this->assertStringContainsString('SIMKPL', (string) $worksheet->getCell('A1')->getValue());
        $this->assertSame('LAPORAN PERGERAKAN KAPAL', $worksheet->getCell('A2')->getValue());
        $this->assertStringContainsString('Status: Disetujui', (string) $worksheet->getCell('A3')->getValue());
        $this->assertStringContainsString('Administrator SIMKPL', (string) $worksheet->getCell('A3')->getValue());

        foreach (VesselMovementExport::HEADINGS as $index => $heading) {
            $column = $this->columnLetter($index + 1);

            $this->assertSame($heading, $worksheet->getCell($column.'5')->getValue(), "Header {$column}5 tidak sesuai.");
        }

        $this->assertSame('R', $worksheet->getHighestColumn());
        $this->assertGreaterThanOrEqual(6, $worksheet->getHighestRow());
        $this->assertSame($movement->reference_number, $worksheet->getCell('A6')->getValue());
        $this->assertSame('KM Ekspor Uji', $worksheet->getCell('B6')->getValue());
        $this->assertSame($movement->vessel->imo_number, $worksheet->getCell('C6')->getValue());
        $this->assertSame('Indonesia', $worksheet->getCell('D6')->getValue());
        $this->assertSame($movement->berth->code, $worksheet->getCell('F6')->getValue());
        $this->assertSame('Petikemas', $worksheet->getCell('O6')->getValue());
        $this->assertSame('Disetujui', $worksheet->getCell('Q6')->getValue());
        $this->assertSame($movement->spb_number, $worksheet->getCell('R6')->getValue());
        $this->assertSame('A5:R6', $worksheet->getAutoFilter()->getRange());
    }

    public function test_export_maps_every_row_to_exactly_eighteen_values(): void
    {
        $movement = $this->createMovement();

        $export = new VesselMovementExport(VesselMovement::query());
        $row = $export->map($movement->fresh([
            'vessel',
            'port',
            'berth',
            'shippingAgency',
        ]));

        $this->assertCount(18, $row);
        $this->assertSame($movement->reference_number, $row[0]);
        $this->assertSame('KM Ekspor Uji', $row[1]);
        $this->assertSame($movement->vessel->imo_number, $row[2]);
        $this->assertSame('Indonesia', $row[3]);
        $this->assertSame('Petikemas', $row[14]);
        $this->assertSame('-', $row[15]);
        $this->assertSame('Disetujui', $row[16]);
        $this->assertSame($movement->spb_number, $row[17]);
    }

    public function test_export_only_contains_movements_matching_the_applied_query(): void
    {
        $matching = $this->createMovement();
        $this->createMovement(['status' => MovementStatus::Pending, 'voyage_number' => 'VOY-PENDING']);

        $export = new VesselMovementExport(
            VesselMovement::query()->where('status', MovementStatus::Approved->value),
        );

        $worksheet = $this->exportToWorksheet($export);

        $this->assertSame(6, $worksheet->getHighestRow());
        $this->assertSame($matching->spb_number, $worksheet->getCell('R6')->getValue());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createMovement(array $overrides = []): VesselMovement
    {
        $this->movementSequence++;
        $portCode = 'TJP'.$this->movementSequence;

        $agency = ShippingAgency::factory()->create(['name' => 'PT Agen Uji']);
        $port = Port::factory()->create([
            'code' => $portCode,
            'name' => 'Pelabuhan Uji',
        ]);
        $berth = $port->berths()->create([
            'code' => $portCode.'-01',
            'name' => $portCode.'-01',
            'type' => 'dermaga',
            'is_active' => true,
        ]);
        $vessel = Vessel::factory()->for($agency)->create([
            'name' => 'KM Ekspor Uji',
            'imo_number' => sprintf('IMO %07d', 9000000 + $this->movementSequence),
            'flag' => 'Indonesia',
        ]);

        return VesselMovement::factory()
            ->for($vessel)
            ->for($port)
            ->create(array_merge([
                'berth_id' => $berth->id,
                'status' => MovementStatus::Approved,
                'movement_type' => 'arrival',
                'spb_number' => sprintf('SPB/%s/2026/%04d', $portCode, $this->movementSequence),
                'spb_date' => '2026-06-15',
                'arrival_at' => '2026-06-15 10:00:00',
                'captain_name' => 'Capt. Ekspor',
                'cargo_description' => 'Petikemas',
                'cargo_tonnage' => null,
                'purpose' => 'Bongkar muat',
                'notes' => 'Catatan uji',
            ], $overrides));
    }

    private function exportToWorksheet(VesselMovementExport $export): Worksheet
    {
        $contents = Excel::raw($export, ExcelFormat::XLSX);
        $path = tempnam(sys_get_temp_dir(), 'simkpl-export-');

        $this->assertNotFalse($path);

        file_put_contents($path, $contents);

        try {
            return IOFactory::load($path)->getActiveSheet();
        } finally {
            @unlink($path);
        }
    }

    private function columnLetter(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }
}
