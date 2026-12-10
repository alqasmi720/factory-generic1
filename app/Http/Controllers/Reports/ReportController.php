<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\ReportData;
use App\Exports\Reports\ReportWorkbookExport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use App\Services\CompanySettings;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page !== 'reports') {
            return $data;
        }

        $filters = $this->validatedFilters($request);
        $data['reportCustomers'] = DB::table('customers')->where('active', true)->orderBy('name')->get(['id', 'name']);
        $data['reportSuppliers'] = DB::table('suppliers')->where('active', true)->orderBy('name')->get(['id', 'name']);
        $data['reportFilters'] = $filters;

        if ($filters['report_type'] === 'customers') {
            $data['customerReport'] = app(ReportData::class)->customerReport($filters);
            return $data;
        }

        if ($filters['report_type'] === 'suppliers') {
            $data['supplierReport'] = app(ReportData::class)->supplierReport($filters);
            return $data;
        }

        if ($filters['report_type'] !== 'summary') {
            return $data;
        }

        $data['summary'] = app(ReportData::class)->summaryReport($filters);

        return $data;
    }

    public function print(Request $request, ReportData $reports)
    {
        $filters = $this->validatedFilters($request);
        $company = app(CompanySettings::class)->all();
        $data = [
            'filters' => $filters,
            'companyName' => $company['company_name'],
            'factoryAddress' => $company['address'],
            'companyAddress' => $company['address'],
            'factoryPhone' => $company['phone_numbers'],
            'currencyCode' => $company['currency_code'],
            'companyLogoUrl' => $company['logo_url'],
            'printedAt' => now(),
        ];

        if ($filters['report_type'] === 'summary') {
            $data['summary'] = $reports->summaryReport($filters);
        } elseif ($filters['report_type'] === 'customers') {
            $data['customerReport'] = $reports->customerReport($filters);
        } else {
            $data['supplierReport'] = $reports->supplierReport($filters);
        }

        return view('finance.reports.print', $data);
    }

    public function export(Request $request, ReportData $reports)
    {
        abort_unless(extension_loaded('zip'), 422, 'Excel export requires the PHP zip extension. Contact the server administrator.');
        $filters = $this->validatedFilters($request);
        $name = match ($filters['report_type']) {
            'customers' => !empty($filters['customer_id']) ? 'customer-statement-' . Str::slug($reports->customerName((int) $filters['customer_id'])) : 'all-customers',
            'suppliers' => !empty($filters['supplier_id']) ? 'supplier-statement-' . Str::slug($reports->supplierName((int) $filters['supplier_id'])) : 'all-suppliers',
            default => 'overall-summary',
        };
        $filename = $name . '-' . $filters['from'] . '_to_' . $filters['to'] . '.xlsx';

        return Excel::download(new ReportWorkbookExport($filters, $reports), $filename);
    }

    public function validatedFilters(Request $request): array
    {
        $period = $request->query('period', 'month');
        $allowed = ['week', 'month', 'year', 'custom'];
        if (!in_array($period, $allowed, true)) {
            throw ValidationException::withMessages(['period' => 'Choose a valid report period.']);
        }

        $today = CarbonImmutable::today();
        if ($period === 'custom') {
            $validated = $request->validate([
                'period' => 'sometimes|in:custom',
                'from' => 'required|date_format:Y-m-d',
                'to' => 'required|date_format:Y-m-d|after_or_equal:from',
                'report_type' => 'sometimes|in:summary,customers,suppliers',
                'customer_id' => 'nullable|integer|exists:customers,id',
                'supplier_id' => 'nullable|integer|exists:suppliers,id',
                'show_items' => 'nullable|boolean',
            ]);

            return [
                'period' => 'custom',
                'from' => $validated['from'],
                'to' => $validated['to'],
                'preset' => 'custom',
                'report_type' => $validated['report_type'] ?? 'summary',
                'customer_id' => $validated['customer_id'] ?? '',
                'supplier_id' => $validated['supplier_id'] ?? '',
                'show_items' => (bool) ($validated['show_items'] ?? true),
            ];
        }

        $request->validate([
            'period' => 'sometimes|in:week,month,year',
            'report_type' => 'sometimes|in:summary,customers,suppliers',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'supplier_id' => 'nullable|integer|exists:suppliers,id',
            'show_items' => 'nullable|boolean',
        ]);

        $from = CarbonImmutable::parse($request->query('from', $today->startOfMonth()->toDateString()))->startOfDay();
        $to = CarbonImmutable::parse($request->query('to', $today->endOfMonth()->toDateString()))->startOfDay();
        [$presetFrom, $presetTo] = match ($period) {
            'week' => [$today->startOfWeek(), $today->endOfWeek()],
            'year' => [$today->startOfYear(), $today->endOfYear()],
            default => [$today->startOfMonth(), $today->endOfMonth()],
        };
        if ($request->query('from') === null && $request->query('to') === null) {
            $from = $presetFrom;
            $to = $presetTo;
        }
        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to' => 'The end date must be on or after the start date.']);
        }

        return [
            'period' => $period,
            'preset' => $period,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'report_type' => $request->query('report_type', 'summary'),
            'customer_id' => $request->query('customer_id', ''),
            'supplier_id' => $request->query('supplier_id', ''),
            'show_items' => $request->boolean('show_items', true),
        ];
    }

}
