<?php

namespace App\Exports;

use App\Enums\MovementStatus;
use App\Models\VesselMovement;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VesselMovementExport implements FromQuery, ShouldAutoSize, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public const HEADINGS = [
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
    ];

    /**
     * @param  Builder<VesselMovement>  $query
     */
    public function __construct(
        private readonly Builder $query,
        private readonly string $filterSummary = 'Seluruh data',
        private readonly string $generatedBy = 'SIMKPL',
    ) {}

    /**
     * @return Builder<VesselMovement>
     */
    public function query(): Builder
    {
        return $this->query
            ->clone()
            ->with([
                'vessel:id,name,imo_number,flag,shipping_agency_id',
                'vessel.shippingAgency:id,name',
                'shippingAgency:id,name',
                'port:id,name,city',
                'originPort:id,name',
                'destinationPort:id,name',
                'berth:id,name',
            ])
            ->orderBy('id');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return self::HEADINGS;
    }

    /**
     * @param  VesselMovement  $movement
     * @return array<int, mixed>
     */
    public function map($movement): array
    {
        $status = $movement->status instanceof MovementStatus
            ? $movement->status->getLabel()
            : (string) $movement->status;

        $cargo = trim((string) $movement->cargo_description);

        return [
            $movement->reference_number ?? '-',
            $movement->vessel?->name ?? '-',
            $movement->vessel?->imo_number ?? '-',
            $movement->vessel?->flag ?? '-',
            $movement->shippingAgency?->name ?? $movement->vessel?->shippingAgency?->name ?? '-',
            $movement->berth?->name ?? '-',
            $movement->originPort?->name ?? '-',
            $movement->destinationPort?->name ?? '-',
            $movement->eta?->format('d/m/Y H:i') ?? '-',
            $movement->ata?->format('d/m/Y H:i') ?? '-',
            $movement->atb?->format('d/m/Y H:i') ?? '-',
            $movement->etd?->format('d/m/Y H:i') ?? '-',
            $movement->atd?->format('d/m/Y H:i') ?? '-',
            $movement->duration_at_berth !== null
                ? number_format($movement->duration_at_berth, 2, ',', '.')
                : '-',
            $cargo !== '' ? $cargo : '-',
            $movement->tonnage !== null
                ? number_format($movement->tonnage, 2, ',', '.').' ton'
                : '-',
            $status,
            $movement->spb_number ?? '-',
        ];
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function title(): string
    {
        return 'Laporan Pergerakan Kapal';
    }

    /**
     * @return array<string, float|int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 22,
            'B' => 28,
            'C' => 15,
            'D' => 14,
            'E' => 26,
            'F' => 20,
            'G' => 24,
            'H' => 24,
            'I' => 19,
            'J' => 19,
            'K' => 19,
            'L' => 19,
            'M' => 19,
            'N' => 20,
            'O' => 34,
            'P' => 16,
            'Q' => 16,
            'R' => 22,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            5 => [
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B2D45']],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0B2D45']]],
            ],
        ];
    }

    /**
     * @return array<string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max($sheet->getHighestRow(), 5);
                $lastColumn = 'R';

                $sheet->mergeCells("A1:{$lastColumn}1");
                $sheet->mergeCells("A2:{$lastColumn}2");
                $sheet->mergeCells("A3:{$lastColumn}3");

                $sheet->setCellValue('A1', 'SIMKPL — SISTEM INFORMASI MANAJEMEN KAPAL DAN PELABUHAN');
                $sheet->setCellValue('A2', 'LAPORAN PERGERAKAN KAPAL');
                $sheet->setCellValue(
                    'A3',
                    'Filter: '.$this->filterSummary.'   |   Dicetak: '.now()->translatedFormat('d F Y H:i').' WIB   |   Oleh: '.$this->generatedBy,
                );

                $sheet->getStyle('A1:R1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B2D45']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A2:R2')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0B2D45']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9F1F7']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A3:R3')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '334155']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getRowDimension(2)->setRowHeight(22);
                $sheet->getRowDimension(3)->setRowHeight(18);
                $sheet->getRowDimension(4)->setRowHeight(8);
                $sheet->getRowDimension(5)->setRowHeight(34);

                if ($lastRow >= 6) {
                    $range = "A6:{$lastColumn}{$lastRow}";

                    $sheet->getStyle($range)->applyFromArray([
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_HAIR,
                                'color' => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                    ]);

                    for ($row = 6; $row <= $lastRow; $row++) {
                        if ($row % 2 === 0) {
                            $sheet->getStyle("A{$row}:{$lastColumn}{$row}")
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('F8FAFC');
                        }
                    }
                }

                $sheet->setAutoFilter("A5:{$lastColumn}{$lastRow}");
                $sheet->freezePane('A6');
                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0);
                $sheet->getPageSetup()->setPrintArea("A1:{$lastColumn}{$lastRow}");
            },
        ];
    }
}
