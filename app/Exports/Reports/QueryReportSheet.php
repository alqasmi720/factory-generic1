<?php

namespace App\Exports\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomQuerySize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class QueryReportSheet implements FromQuery, WithHeadings, WithMapping, WithTitle, WithCustomStartCell, WithColumnFormatting, WithEvents, ShouldAutoSize, WithCustomQuerySize
{
    public function __construct(
        private Builder $builder,
        private string $sheetTitle,
        private string $reportTitle,
        private string $subtitle,
        private array $headings,
        private array $fields,
        private array $dateFields = [],
        private array $moneyColumns = [],
        private array $integerColumns = [],
        private array $totalsColumns = [],
        private string $totalsLabel = 'Totals',
    ) {}

    public function query(): Builder { return $this->builder; }
    public function title(): string { return mb_substr($this->sheetTitle, 0, 31); }
    public function startCell(): string { return 'A4'; }
    public function headings(): array { return $this->headings; }
    public function querySize(): int { return (int) (clone $this->builder)->count(); }

    public function map($row): array
    {
        return array_map(function ($field) use ($row) {
            $value = $field instanceof \Closure ? $field($row) : ($row->{$field} ?? null);
            if ($value !== null && in_array($field, $this->dateFields, true)) {
                return Date::dateTimeToExcel(CarbonImmutable::parse($value)->toDate());
            }
            return $value;
        }, $this->fields);
    }

    public function columnFormats(): array
    {
        $formats = [];
        foreach ($this->moneyColumns as $column) $formats[$column] = '#,##0.00;[Red]-#,##0.00';
        foreach ($this->integerColumns as $column) $formats[$column] = '#,##0';
        foreach ($this->dateFields as $field) {
            $index = array_search($field, $this->fields, true);
            if ($index !== false) $formats[$this->columnLetter($index + 1)] = 'dd/mm/yyyy';
        }
        return $formats;
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $lastColumn = $this->columnLetter(count($this->headings));
            $lastDataRow = max(4, $sheet->getHighestDataRow());
            $totalRow = $lastDataRow + 1;
            $sheet->mergeCells("A1:{$lastColumn}1");
            $sheet->mergeCells("A2:{$lastColumn}2");
            $sheet->setCellValue('A1', $this->reportTitle);
            $sheet->setCellValue('A2', $this->subtitle);
            $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray(['font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '243B53']]]);
            $sheet->getStyle("A2:{$lastColumn}2")->applyFromArray(['font' => ['italic' => true, 'color' => ['rgb' => '566273']]]);
            $sheet->getStyle("A4:{$lastColumn}4")->applyFromArray(['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E7ECF2']]]);
            $sheet->freezePane('A5');

            $sheet->setCellValue("A{$totalRow}", $this->totalsLabel);
            foreach ($this->totalsColumns as $column) {
                $sheet->setCellValue("{$column}{$totalRow}", $lastDataRow >= 5 ? "=SUM({$column}5:{$column}{$lastDataRow})" : '=0');
            }
            $sheet->getStyle("A{$totalRow}:{$lastColumn}{$totalRow}")->applyFromArray(['font' => ['bold' => true], 'borders' => ['top' => ['borderStyle' => 'thin', 'color' => ['rgb' => '243B53']]]]);
        }];
    }

    private function columnLetter(int $number): string
    {
        $letter = '';
        while ($number > 0) { $remainder = ($number - 1) % 26; $letter = chr(65 + $remainder) . $letter; $number = intdiv($number - 1, 26); }
        return $letter;
    }
}
