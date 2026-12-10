<?php

namespace App\Exports\Reports;

use App\Services\CompanySettings;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class SummaryReportSheet implements FromArray, WithHeadings, WithTitle, WithEvents, WithColumnFormatting, WithCustomStartCell, ShouldAutoSize
{
    public function __construct(private array $summary, private string $subtitle) {}
    public function title(): string { return 'Summary'; }
    public function headings(): array
    {
        $currency = app(CompanySettings::class)->all()['currency_code'];
        return ['Section', 'Measure', 'Amount (' . $currency . ')'];
    }
    public function startCell(): string { return 'A4'; }

    public function array(): array
    {
        $rows = [
            ['Sales', 'Total sales', $this->summary['sales_owed']],
            ['Sales', 'Received', $this->summary['sales_received']],
            ['Sales', 'Still to receive', $this->summary['sales_remaining']],
            ['Sales', 'Old balance (from before this period)', $this->summary['customer_opening_balances']],
            ['Purchases', 'Total purchases', $this->summary['purchases_owed']],
            ['Purchases', 'Paid', $this->summary['purchases_paid']],
            ['Purchases', 'Still to pay', $this->summary['purchases_remaining']],
            ['Purchases', 'Old balance (from before this period)', $this->summary['supplier_opening_balances']],
            ['Customers', 'Unallocated advance payments', $this->summary['customer_advances']],
            ['Suppliers', 'Unallocated advance payments', $this->summary['supplier_advances']],
            ['Overall', 'Total sales and purchases', '=SUM(C5,C10)'],
        ];
        return $rows;
    }

    public function columnFormats(): array { return ['C' => '#,##0.00;[Red]-#,##0.00']; }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $sheet->mergeCells('A1:C1');
            $sheet->mergeCells('A2:C2');
            $sheet->setCellValue('A1', 'Overall summary');
            $sheet->setCellValue('A2', $this->subtitle);
            $sheet->getStyle('A1:C1')->applyFromArray(['font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '243B53']]]);
            $sheet->getStyle('A2:C2')->getFont()->setItalic(true);
            $sheet->getStyle('A4:C4')->applyFromArray(['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E7ECF2']]]);
            $sheet->getStyle('A15:C15')->applyFromArray(['font' => ['bold' => true], 'borders' => ['top' => ['borderStyle' => 'thin', 'color' => ['rgb' => '243B53']]]]);
            $sheet->freezePane('A5');
        }];
    }
}
