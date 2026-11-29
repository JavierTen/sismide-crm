<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Hoja de Excel a partir de filas ya armadas, con el formato de los listados
 * del sistema: encabezado fijo, filtro y columnas ajustadas. Los ceros se
 * escriben como 0.
 */
class ArraySheet implements FromArray, WithEvents, WithHeadings, WithStrictNullComparison, WithTitle
{
    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, int>  $moneyColumns  columnas (desde 1) con formato de pesos
     * @param  array<int, int>  $wrapColumns  columnas (desde 1) de texto largo o de varias líneas: ancho fijo y texto ajustado
     */
    public function __construct(
        private readonly string $title,
        private readonly array $headings,
        private readonly array $rows,
        private readonly array $moneyColumns = [],
        private readonly array $wrapColumns = [],
    ) {
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet   = $event->sheet->getDelegate();
                $lastCol = Coordinate::stringFromColumnIndex(max(count($this->headings), 1));
                $lastRow = count($this->rows) + 1;

                $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E40AF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);

                foreach ($this->moneyColumns as $column) {
                    $letter = Coordinate::stringFromColumnIndex($column);
                    $sheet->getStyle("{$letter}2:{$letter}{$lastRow}")->getNumberFormat()->setFormatCode('"$"#,##0');
                }

                for ($i = 1; $i <= count($this->headings); $i++) {
                    if (in_array($i, $this->wrapColumns, true)) {
                        $letter = Coordinate::stringFromColumnIndex($i);
                        $sheet->getColumnDimensionByColumn($i)->setWidth(70);
                        $sheet->getStyle("{$letter}2:{$letter}{$lastRow}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

                        continue;
                    }

                    $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
                }

                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:{$lastCol}1");
            },
        ];
    }
}
