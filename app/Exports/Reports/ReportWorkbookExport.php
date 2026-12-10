<?php

namespace App\Exports\Reports;

use App\Services\Reports\ReportData;
use Carbon\CarbonImmutable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ReportWorkbookExport implements WithMultipleSheets
{
    public function __construct(private array $filters, private ReportData $reports) {}

    public function sheets(): array
    {
        $period = CarbonImmutable::parse($this->filters['from'])->format('d M Y') . ' to ' . CarbonImmutable::parse($this->filters['to'])->format('d M Y');
        $generated = now()->format('d M Y H:i');
        $subtitle = "Period: {$period} | Generated: {$generated}";

        if ($this->filters['report_type'] === 'summary') {
            return [new SummaryReportSheet($this->reports->summaryReport($this->filters), $subtitle)];
        }

        if ($this->filters['report_type'] === 'customers') {
            if (empty($this->filters['customer_id'])) {
                return [new QueryReportSheet(
                    $this->reports->customerRowsExportQuery($this->filters), 'Customers', 'All customers', $subtitle,
                    ['Customer', 'Orders', 'Total sales', 'Received', 'Still to receive', 'Old balance', 'Total due'],
                    ['name', 'order_count', 'total_sales', 'received', 'still_to_receive', 'old_balance', 'total_due'],
                    [], ['C', 'D', 'E', 'F', 'G'], ['B'], ['B', 'C', 'D', 'E', 'F', 'G'],
                )];
            }

            $customerName = $this->reports->customerName((int) $this->filters['customer_id']) ?: 'Customer';
            $sheets = [new QueryReportSheet(
                $this->reports->customerStatementExportQuery($this->filters), 'Statement', "Customer statement: {$customerName}", $subtitle,
                ['Order date', 'Order no.', 'Total sales', 'Received', 'Still to receive'],
                ['ordered_at', 'number', 'total', 'received', 'still_to_receive'], ['ordered_at'], ['C', 'D', 'E'], [], ['C', 'D', 'E'],
            )];

            if (!empty($this->filters['show_items'])) {
                $sheets[] = new QueryReportSheet(
                    $this->reports->customerItemsExportQuery($this->filters), 'Items', "Items for: {$customerName}", $subtitle,
                    ['Order no.', 'Order date', 'Item', 'Details', 'Quantity', 'Rate', 'Amount'],
                    [
                        'order_number', 'ordered_at',
                        'description',
                        fn ($row) => collect([
                            $row->custom_fields ? json_decode($row->custom_fields, true) : null,
                        ])->filter()->flatMap(function ($values) {
                            if (!is_array($values)) return [$values];
                            return collect($values)->map(fn ($value, $key) => is_array($value)
                                ? $key . ': ' . implode(', ', $value)
                                : $key . ': ' . $value);
                        })->implode(' · '),
                        'quantity', 'unit_price', 'line_total',
                    ],
                    ['ordered_at'], ['F', 'G'], ['E'], ['E', 'G'],
                );
            }

            return $sheets;
        }

        if (empty($this->filters['supplier_id'])) {
            return [new QueryReportSheet(
                $this->reports->supplierRowsExportQuery($this->filters), 'Suppliers', 'All suppliers', $subtitle,
                ['Supplier', 'Purchases', 'Total purchases', 'Paid', 'Still to pay', 'Old balance', 'Total due'],
                ['name', 'purchase_count', 'total_purchases', 'paid', 'still_to_pay', 'old_balance', 'total_due'],
                [], ['C', 'D', 'E', 'F', 'G'], ['B'], ['B', 'C', 'D', 'E', 'F', 'G'],
            )];
        }

        $supplierName = $this->reports->supplierName((int) $this->filters['supplier_id']) ?: 'Supplier';

        return [new QueryReportSheet(
            $this->reports->supplierStatementExportQuery($this->filters), 'Statement', "Supplier statement: {$supplierName}", $subtitle,
            ['Date', 'Purchase no.', 'Description', 'Status', 'Total purchases', 'Paid', 'Still to pay'],
            ['purchased_at', 'number', 'description', 'status', 'total', 'paid', 'still_to_pay'],
            ['purchased_at'], ['E', 'F', 'G'], [], ['E', 'F', 'G'],
        )];
    }
}
