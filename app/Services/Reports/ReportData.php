<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReportData
{
    private function unallocatedCustomerPayments(CarbonImmutable $start, CarbonImmutable $end): string
    {
        $payments = DB::table('customer_payments')
            ->whereNull('voided_at')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['id', 'amount']);
        $sum = '0.00';
        foreach ($payments as $payment) {
            $allocated = (string) DB::table('customer_payment_allocations')
                ->where('customer_payment_id', $payment->id)
                ->sum('amount');
            $sum = bcadd($sum, bcsub((string) $payment->amount, $allocated ?: '0.00', 2), 2);
        }
        return $sum;
    }

    private function unallocatedSupplierPayments(CarbonImmutable $start, CarbonImmutable $end): string
    {
        $payments = DB::table('supplier_payments')
            ->whereNull('voided_at')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['id', 'amount']);
        $sum = '0.00';
        foreach ($payments as $payment) {
            $allocated = (string) DB::table('supplier_payment_allocations')
                ->where('supplier_payment_id', $payment->id)
                ->sum('amount');
            $sum = bcadd($sum, bcsub((string) $payment->amount, $allocated ?: '0.00', 2), 2);
        }
        return $sum;
    }
    private function decimalSum($rows, string $column): string
    {
        $sum = '0.00';
        foreach ($rows as $row) {
            $sum = bcadd($sum, (string) ($row->{$column} ?? '0'), 2);
        }
        return $sum;
    }

    public function customerName(int $id): string
    {
        return (string) DB::table('customers')->where('id', $id)->value('name');
    }

    public function supplierName(int $id): string
    {
        return (string) DB::table('suppliers')->where('id', $id)->value('name');
    }

    public function customerRowsExportQuery(array $filters)
    {
        $start = CarbonImmutable::parse($filters['from'])->startOfDay();
        $end = CarbonImmutable::parse($filters['to'])->endOfDay();
        $orders = DB::table('orders as o')->whereNotIn('o.status', ['Cancelled'])->whereBetween('o.ordered_at', [$start, $end])
            ->select('o.customer_id')->selectRaw('count(*) as order_count, coalesce(sum(o.total), 0) as total_sales')->groupBy('o.customer_id');
        $received = DB::table('customer_payment_allocations as a')->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')
            ->join('orders as o', 'o.id', '=', 'a.order_id')->whereNull('p.voided_at')->whereNotIn('o.status', ['Cancelled'])
            ->whereBetween('o.ordered_at', [$start, $end])->select('o.customer_id')->selectRaw('sum(a.amount) as received')->groupBy('o.customer_id');

        return DB::table('customers as c')->leftJoinSub($orders, 'ot', 'ot.customer_id', '=', 'c.id')->leftJoinSub($received, 'rc', 'rc.customer_id', '=', 'c.id')
            ->where(fn ($query) => $query->whereNotNull('ot.customer_id')->orWhere('c.opening_balance', '!=', 0))->orderBy('c.name')
            ->select(['c.name', DB::raw('coalesce(ot.order_count,0) as order_count'), DB::raw('coalesce(ot.total_sales,0) as total_sales'), DB::raw('coalesce(rc.received,0) as received'), DB::raw('(coalesce(ot.total_sales,0)-coalesce(rc.received,0)) as still_to_receive'), DB::raw('coalesce(c.opening_balance,0) as old_balance'), DB::raw('(coalesce(c.opening_balance,0)+coalesce(ot.total_sales,0)-coalesce(rc.received,0)) as total_due')]);
    }

    public function customerStatementExportQuery(array $filters)
    {
        $start = CarbonImmutable::parse($filters['from'])->startOfDay();
        $end = CarbonImmutable::parse($filters['to'])->endOfDay();
        $paid = DB::table('customer_payment_allocations as a')->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')
            ->whereNull('p.voided_at')->select('a.order_id')->selectRaw('sum(a.amount) as received')->groupBy('a.order_id');

        return DB::table('orders as o')->leftJoinSub($paid, 'paid', 'paid.order_id', '=', 'o.id')
            ->where('o.customer_id', $filters['customer_id'])->whereNotIn('o.status', ['Cancelled'])->whereBetween('o.ordered_at', [$start, $end])
            ->orderBy('o.ordered_at')->orderBy('o.id')
            ->select(['o.ordered_at', 'o.number', 'o.total', DB::raw('coalesce(paid.received,0) as received'), DB::raw('(o.total-coalesce(paid.received,0)) as still_to_receive')]);
    }

    public function customerItemsExportQuery(array $filters)
    {
        $start = CarbonImmutable::parse($filters['from'])->startOfDay();
        $end = CarbonImmutable::parse($filters['to'])->endOfDay();

        return DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.customer_id', $filters['customer_id'])->whereNotIn('o.status', ['Cancelled'])->whereBetween('o.ordered_at', [$start, $end])
            ->orderBy('o.ordered_at')->orderBy('o.id')->orderBy('i.id')
            ->select(['o.number as order_number', 'o.ordered_at', 'i.description', 'i.custom_fields', 'i.quantity', 'i.unit_price', 'i.line_total']);
    }

    public function supplierRowsExportQuery(array $filters)
    {
        $start = CarbonImmutable::parse($filters['from'])->startOfDay();
        $end = CarbonImmutable::parse($filters['to'])->endOfDay();
        $excluded = ['Cancelled', 'Void', 'Voided'];
        $purchases = DB::table('purchases as pu')->whereNotIn('pu.status', $excluded)->whereBetween('pu.purchased_at', [$start, $end])
            ->select('pu.supplier_id')->selectRaw('count(*) as purchase_count, coalesce(sum(pu.total),0) as total_purchases')->groupBy('pu.supplier_id');
        $paid = DB::table('supplier_payment_allocations as a')->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
            ->join('purchases as pu', 'pu.id', '=', 'a.purchase_id')->whereNull('p.voided_at')->whereNotIn('pu.status', $excluded)
            ->whereBetween('pu.purchased_at', [$start, $end])->select('pu.supplier_id')->selectRaw('sum(a.amount) as paid')->groupBy('pu.supplier_id');

        return DB::table('suppliers as s')->leftJoinSub($purchases, 'pt', 'pt.supplier_id', '=', 's.id')->leftJoinSub($paid, 'ps', 'ps.supplier_id', '=', 's.id')
            ->where(fn ($query) => $query->whereNotNull('pt.supplier_id')->orWhere('s.opening_balance', '!=', 0))->orderBy('s.name')
            ->select(['s.name', DB::raw('coalesce(pt.purchase_count,0) as purchase_count'), DB::raw('coalesce(pt.total_purchases,0) as total_purchases'), DB::raw('coalesce(ps.paid,0) as paid'), DB::raw('(coalesce(pt.total_purchases,0)-coalesce(ps.paid,0)) as still_to_pay'), DB::raw('coalesce(s.opening_balance,0) as old_balance'), DB::raw('(coalesce(s.opening_balance,0)+coalesce(pt.total_purchases,0)-coalesce(ps.paid,0)) as total_due')]);
    }

    public function supplierStatementExportQuery(array $filters)
    {
        $start = CarbonImmutable::parse($filters['from'])->startOfDay();
        $end = CarbonImmutable::parse($filters['to'])->endOfDay();
        $excluded = ['Cancelled', 'Void', 'Voided'];
        $paid = DB::table('supplier_payment_allocations as a')->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
            ->whereNull('p.voided_at')->select('a.purchase_id')->selectRaw('sum(a.amount) as paid')->groupBy('a.purchase_id');

        return DB::table('purchases as pu')->leftJoinSub($paid, 'paid', 'paid.purchase_id', '=', 'pu.id')
            ->where('pu.supplier_id', $filters['supplier_id'])->whereNotIn('pu.status', $excluded)->whereBetween('pu.purchased_at', [$start, $end])
            ->orderBy('pu.purchased_at')->orderBy('pu.id')
            ->select(['pu.purchased_at', 'pu.number', 'pu.description', 'pu.status', 'pu.total', DB::raw('coalesce(paid.paid,0) as paid'), DB::raw('(pu.total-coalesce(paid.paid,0)) as still_to_pay')]);
    }

    public function summaryReport(array $filters): array
    {
        $start = CarbonImmutable::parse($filters['from'])->startOfDay();
        $end = CarbonImmutable::parse($filters['to'])->endOfDay();
        $orders = DB::table('orders')->whereNotIn('status', ['Cancelled'])->whereBetween('ordered_at', [$start, $end]);
        $purchases = DB::table('purchases')->whereNotIn('status', ['Cancelled', 'Void', 'Voided'])->whereBetween('purchased_at', [$start, $end]);
        $salesOwed = (string) (clone $orders)->sum('total');
        $salesReceived = (string) DB::table('customer_payment_allocations as a')->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')->join('orders as o', 'o.id', '=', 'a.order_id')->whereNull('p.voided_at')->whereNotIn('o.status', ['Cancelled'])->whereBetween('o.ordered_at', [$start, $end])->sum('a.amount');
        $purchasesOwed = (string) (clone $purchases)->sum('total');
        $purchasesPaid = (string) DB::table('supplier_payment_allocations as a')->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')->join('purchases as pu', 'pu.id', '=', 'a.purchase_id')->whereNull('p.voided_at')->whereNotIn('pu.status', ['Cancelled', 'Void', 'Voided'])->whereBetween('pu.purchased_at', [$start, $end])->sum('a.amount');
        $salesOwed = number_format((float) $salesOwed, 2, '.', '');
        $salesReceived = number_format((float) $salesReceived, 2, '.', '');
        $purchasesOwed = number_format((float) $purchasesOwed, 2, '.', '');
        $purchasesPaid = number_format((float) $purchasesPaid, 2, '.', '');

        return [
            'sales_owed' => (float) $salesOwed, 'sales_received' => (float) $salesReceived, 'sales_remaining' => (float) bcsub($salesOwed, $salesReceived, 2),
            'purchases_owed' => (float) $purchasesOwed, 'purchases_paid' => (float) $purchasesPaid, 'purchases_remaining' => (float) bcsub($purchasesOwed, $purchasesPaid, 2),
            'customer_opening_balances' => (float) number_format((float) DB::table('customers')->sum('opening_balance'), 2, '.', ''),
            'supplier_opening_balances' => (float) number_format((float) DB::table('suppliers')->sum('opening_balance'), 2, '.', ''),
            'customer_advances' => (float) $this->unallocatedCustomerPayments($start, $end),
            'supplier_advances' => (float) $this->unallocatedSupplierPayments($start, $end),
        ];
    }

    public function customerReport(array $filters): array
    {
        $start = CarbonImmutable::parse($filters['from'])->startOfDay();
        $end = CarbonImmutable::parse($filters['to'])->endOfDay();
        $selectedCustomer = $filters['customer_id'] ?: null;

        $orderTotals = DB::table('orders as o')
            ->whereNotIn('o.status', ['Cancelled'])
            ->whereBetween('o.ordered_at', [$start, $end])
            ->when($selectedCustomer, fn ($query) => $query->where('o.customer_id', $selectedCustomer))
            ->select('o.customer_id')
            ->selectRaw('count(*) as order_count, coalesce(sum(o.total), 0) as total_sales')
            ->groupBy('o.customer_id');

        $receivedByCustomer = DB::table('customer_payment_allocations as a')
            ->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')
            ->join('orders as o', 'o.id', '=', 'a.order_id')
            ->whereNull('p.voided_at')
            ->whereNotIn('o.status', ['Cancelled'])
            ->whereBetween('o.ordered_at', [$start, $end])
            ->when($selectedCustomer, fn ($query) => $query->where('o.customer_id', $selectedCustomer))
            ->select('o.customer_id')
            ->selectRaw('coalesce(sum(a.amount), 0) as received')
            ->groupBy('o.customer_id');

        $customers = DB::table('customers as c')
            ->leftJoinSub(clone $orderTotals, 'ot', 'ot.customer_id', '=', 'c.id')
            ->leftJoinSub(clone $receivedByCustomer, 'rc', 'rc.customer_id', '=', 'c.id')
            ->where(function ($query) use ($selectedCustomer) {
                if (!$selectedCustomer) {
                    $query->whereNotNull('ot.customer_id')->orWhere('c.opening_balance', '!=', 0);
                }
            })
            ->when($selectedCustomer, fn ($query) => $query->where('c.id', $selectedCustomer))
            ->orderBy('c.name')
            ->get([
                'c.id', 'c.name', 'c.opening_balance',
                DB::raw('coalesce(ot.order_count, 0) as order_count'),
                DB::raw('coalesce(ot.total_sales, 0) as total_sales'),
                DB::raw('coalesce(rc.received, 0) as received'),
                DB::raw('(coalesce(ot.total_sales, 0) - coalesce(rc.received, 0)) as still_to_receive'),
                DB::raw('(coalesce(c.opening_balance, 0) + coalesce(ot.total_sales, 0) - coalesce(rc.received, 0)) as total_due'),
            ]);

        $totals = [
            'orders' => (int) $customers->sum('order_count'),
            'sales' => (float) $customers->sum('total_sales'),
            'received' => (float) $customers->sum('received'),
            'still_to_receive' => (float) $customers->sum('still_to_receive'),
            'old_balance' => (float) $customers->sum('opening_balance'),
            'total_due' => (float) $customers->sum('total_due'),
        ];

        if (!$selectedCustomer) {
            return ['mode' => 'all', 'rows' => $customers, 'totals' => $totals, 'statement' => null];
        }

        $customer = $customers->first();
        $orders = DB::table('orders as o')
            ->leftJoinSub(
                DB::table('customer_payment_allocations as a')
                    ->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')
                    ->whereNull('p.voided_at')
                    ->select('a.order_id')
                    ->selectRaw('coalesce(sum(a.amount), 0) as received')
                    ->groupBy('a.order_id'),
                'paid', 'paid.order_id', '=', 'o.id'
            )
            ->where('o.customer_id', $selectedCustomer)
            ->whereNotIn('o.status', ['Cancelled'])
            ->whereBetween('o.ordered_at', [$start, $end])
            ->orderBy('o.ordered_at')
            ->orderBy('o.id')
            ->get([
                'o.id', 'o.number', 'o.ordered_at', 'o.total',
                DB::raw('coalesce(paid.received, 0) as received'),
                DB::raw('(o.total - coalesce(paid.received, 0)) as still_to_receive'),
            ]);

        $orderIds = $orders->pluck('id');
        $payments = $orderIds->isEmpty() ? collect() : DB::table('customer_payment_allocations as a')
            ->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')
            ->whereNull('p.voided_at')
            ->whereIn('a.order_id', $orderIds)
            ->orderBy('p.paid_at')
            ->get(['a.order_id', 'p.paid_at', 'p.number', 'a.amount']);

        $paymentsByOrder = $payments->groupBy('order_id');
        $itemsByOrder = collect();
        if (!empty($filters['show_items']) && $orderIds->isNotEmpty()) {
            $itemsByOrder = DB::table('order_items')->whereIn('order_id', $orderIds)->orderBy('id')
                ->get(['order_id', 'description', 'custom_fields', 'quantity', 'unit_price', 'line_total'])
                ->groupBy('order_id');
        }
        $statement = [
            'customer' => $customer,
            'orders' => $orders,
            'payments_by_order' => $paymentsByOrder,
            'items_by_order' => $itemsByOrder,
            'old_balance' => (float) ($customer->opening_balance ?? 0),
            'totals' => $totals,
        ];

        return ['mode' => 'single', 'rows' => $customers, 'totals' => $totals, 'statement' => $statement];
    }

    public function supplierReport(array $filters): array
    {
        $start = CarbonImmutable::parse($filters['from'])->startOfDay();
        $end = CarbonImmutable::parse($filters['to'])->endOfDay();
        $selectedSupplier = $filters['supplier_id'] ?: null;
        $purchaseStatusesExcluded = ['Cancelled', 'Void', 'Voided'];

        $purchaseTotals = DB::table('purchases as pu')
            ->whereNotIn('pu.status', $purchaseStatusesExcluded)
            ->whereBetween('pu.purchased_at', [$start, $end])
            ->when($selectedSupplier, fn ($query) => $query->where('pu.supplier_id', $selectedSupplier))
            ->select('pu.supplier_id')
            ->selectRaw('count(*) as purchase_count, coalesce(sum(pu.total), 0) as total_purchases')
            ->groupBy('pu.supplier_id');

        $paidBySupplier = DB::table('supplier_payment_allocations as a')
            ->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
            ->join('purchases as pu', 'pu.id', '=', 'a.purchase_id')
            ->whereNull('p.voided_at')
            ->whereNotIn('pu.status', $purchaseStatusesExcluded)
            ->whereBetween('pu.purchased_at', [$start, $end])
            ->when($selectedSupplier, fn ($query) => $query->where('pu.supplier_id', $selectedSupplier))
            ->select('pu.supplier_id')
            ->selectRaw('coalesce(sum(a.amount), 0) as paid')
            ->groupBy('pu.supplier_id');

        $suppliers = DB::table('suppliers as s')
            ->leftJoinSub(clone $purchaseTotals, 'pt', 'pt.supplier_id', '=', 's.id')
            ->leftJoinSub(clone $paidBySupplier, 'ps', 'ps.supplier_id', '=', 's.id')
            ->where(function ($query) use ($selectedSupplier) {
                if (!$selectedSupplier) {
                    $query->whereNotNull('pt.supplier_id')->orWhere('s.opening_balance', '!=', 0);
                }
            })
            ->when($selectedSupplier, fn ($query) => $query->where('s.id', $selectedSupplier))
            ->orderBy('s.name')
            ->get([
                's.id', 's.name', 's.opening_balance',
                DB::raw('coalesce(pt.purchase_count, 0) as purchase_count'),
                DB::raw('coalesce(pt.total_purchases, 0) as total_purchases'),
                DB::raw('coalesce(ps.paid, 0) as paid'),
                DB::raw('(coalesce(pt.total_purchases, 0) - coalesce(ps.paid, 0)) as still_to_pay'),
                DB::raw('(coalesce(s.opening_balance, 0) + coalesce(pt.total_purchases, 0) - coalesce(ps.paid, 0)) as total_due'),
            ]);

        $totals = [
            'purchases' => (int) $suppliers->sum('purchase_count'),
            'total_purchases' => (float) $suppliers->sum('total_purchases'),
            'paid' => (float) $suppliers->sum('paid'),
            'still_to_pay' => (float) $suppliers->sum('still_to_pay'),
            'old_balance' => (float) $suppliers->sum('opening_balance'),
            'total_due' => (float) $suppliers->sum('total_due'),
        ];

        if (!$selectedSupplier) {
            return ['mode' => 'all', 'rows' => $suppliers, 'totals' => $totals, 'statement' => null];
        }

        $supplier = $suppliers->first();
        $purchases = DB::table('purchases as pu')
            ->leftJoinSub(
                DB::table('supplier_payment_allocations as a')
                    ->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
                    ->whereNull('p.voided_at')
                    ->select('a.purchase_id')
                    ->selectRaw('coalesce(sum(a.amount), 0) as paid')
                    ->groupBy('a.purchase_id'),
                'paid', 'paid.purchase_id', '=', 'pu.id'
            )
            ->where('pu.supplier_id', $selectedSupplier)
            ->whereNotIn('pu.status', $purchaseStatusesExcluded)
            ->whereBetween('pu.purchased_at', [$start, $end])
            ->orderBy('pu.purchased_at')
            ->orderBy('pu.id')
            ->get([
                'pu.id', 'pu.number', 'pu.purchased_at', 'pu.description', 'pu.status', 'pu.total',
                DB::raw('coalesce(paid.paid, 0) as paid'),
                DB::raw('(pu.total - coalesce(paid.paid, 0)) as still_to_pay'),
            ]);

        $purchaseIds = $purchases->pluck('id');
        $payments = $purchaseIds->isEmpty() ? collect() : DB::table('supplier_payment_allocations as a')
            ->join('supplier_payments as p', 'p.id', '=', 'a.supplier_payment_id')
            ->whereNull('p.voided_at')
            ->whereIn('a.purchase_id', $purchaseIds)
            ->orderBy('p.paid_at')
            ->get(['a.purchase_id', 'p.paid_at', 'p.number', 'a.amount']);

        return [
            'mode' => 'single',
            'rows' => $suppliers,
            'totals' => $totals,
            'statement' => [
                'supplier' => $supplier,
                'purchases' => $purchases,
                'payments_by_purchase' => $payments->groupBy('purchase_id'),
                'old_balance' => (float) ($supplier->opening_balance ?? 0),
                'totals' => $totals,
            ],
        ];
    }
}
