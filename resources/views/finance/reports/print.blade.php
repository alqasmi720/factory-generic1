@php
    $titles = ['summary' => 'Overall summary', 'customers' => 'Customer report', 'suppliers' => 'Supplier report'];
    $title = $titles[$filters['report_type']] ?? 'Report';
    $money = fn ($value) => number_format((float) $value, floor((float) $value) == (float) $value ? 0 : 2);
    $fromLabel = \Carbon\Carbon::parse($filters['from'])->format('d M Y');
    $toLabel = \Carbon\Carbon::parse($filters['to'])->format('d M Y');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $companyName }} · {{ $title }}</title>
    <link href="{{ asset('css/fonts.css') }}" rel="stylesheet">
    <style>
        @page { size:A4 portrait; margin:12mm; }
        @media print { * { animation:none!important; transition:none!important; } thead { display:table-header-group; } tr { break-inside:avoid; } tfoot { display:table-row-group; } body { background:#fff; } .toolbar { display:none!important; } }
        * { box-sizing:border-box; }
        body { margin:0; background:#eef1f5; color:#111827; font:12px/1.45 "Plus Jakarta Sans","Noto Nastaliq Urdu","Noto Naskh Arabic",Tahoma,"Segoe UI",Arial,sans-serif; }
        .toolbar { position:sticky; top:0; z-index:3; display:flex; justify-content:flex-end; gap:10px; padding:12px 20px; background:#fff; border-bottom:1px solid #d6dbe2; }
        .toolbar button,.toolbar a { border:1px solid #cfd5dd; border-radius:6px; padding:9px 14px; background:#fff; color:#111827; text-decoration:none; font:inherit; cursor:pointer; }
        .sheet { width:210mm; min-height:297mm; margin:18px auto; padding:14mm; background:#fff; box-shadow:0 4px 18px #0002; }
        .header { display:flex; justify-content:space-between; gap:20px; border-bottom:2px solid #1f2937; padding-bottom:12px; }
        .company { font-size:20px; font-weight:800; }
        .muted { color:#6b7280; }
        .tagline { color:#657080; font-size:11px; }
        h1 { margin:0; font-size:22px; }
        .filters { margin:12px 0 18px; padding:10px 12px; background:#f6f7f9; border-radius:6px; }
        table { width:100%; border-collapse:collapse; margin:10px 0 16px; }
        th,td { border-bottom:1px solid #e5e7eb; padding:8px 7px; vertical-align:top; }
        th { background:#f3f4f6; text-align:left; }
        .num { text-align:right; white-space:nowrap; }
        tfoot th, tfoot td { border-top:2px solid #111827; font-weight:800; }
        .section { margin:16px 0 8px; font-size:15px; }
        .due { color:#b42318; }
        .hint { color:#6b7280; }
        .footer { margin-top:10mm; padding-top:3mm; border-top:1px solid #d1d5db; display:flex; justify-content:space-between; color:#6b7280; }
    </style>
</head>
<body>
    <div class="toolbar"><a href="/?page_name=reports">Back to reports</a><button type="button" onclick="window.print()">Print / Save as PDF</button></div>
    <main class="sheet">
        <header class="header">
            <div>
                @if(!empty($companyLogoUrl))<img src="{{ $companyLogoUrl }}" alt="" style="max-height:60px;max-width:160px;display:block;margin-bottom:8px">@endif
                <div class="company">{{ $companyName }}</div>
                @if(!empty($companyTagline))<div class="tagline">{{ $companyTagline }}</div>@endif
                @if(!empty($factoryAddress))<div class="muted">{{ $factoryAddress }}</div>@endif
                @if(!empty($factoryPhone))<div class="muted">{{ $factoryPhone }}</div>@endif
                @if(!empty($companyEmail))<div class="muted">{{ $companyEmail }}</div>@endif
            </div>
            <div style="text-align:right"><h1>{{ $title }}</h1><div class="muted">{{ $fromLabel }} to {{ $toLabel }}</div></div>
        </header>

        <div class="filters">
            Period: {{ $fromLabel }} to {{ $toLabel }}
            @if(!empty($filters['customer_id'])) · Selected customer @endif
            @if(!empty($filters['supplier_id'])) · Selected supplier @endif
        </div>

        @if($filters['report_type'] === 'summary')
            <h2 class="section">Sales</h2>
            <table>
                <tbody>
                    <tr><td>Total sales</td><td class="num">{{ $money($summary['sales_owed']) }}</td></tr>
                    <tr><td>Received</td><td class="num">{{ $money($summary['sales_received']) }}</td></tr>
                    <tr><td>Still to receive</td><td class="num">{{ $money($summary['sales_remaining']) }}</td></tr>
                    <tr><td>Old balance (from before this period)</td><td class="num">{{ $money($summary['customer_opening_balances']) }}</td></tr>
                </tbody>
            </table>
            <h2 class="section">Purchases</h2>
            <table>
                <tbody>
                    <tr><td>Total purchases</td><td class="num">{{ $money($summary['purchases_owed']) }}</td></tr>
                    <tr><td>Paid</td><td class="num">{{ $money($summary['purchases_paid']) }}</td></tr>
                    <tr><td>Still to pay</td><td class="num">{{ $money($summary['purchases_remaining']) }}</td></tr>
                    <tr><td>Old balance (from before this period)</td><td class="num">{{ $money($summary['supplier_opening_balances']) }}</td></tr>
                </tbody>
            </table>
            @if(($summary['customer_advances'] ?? 0) > 0)
                <h2 class="section">Unallocated customer advance payments</h2>
                <table><tbody><tr><td>Customer advances</td><td class="num">{{ $money($summary['customer_advances']) }}</td></tr></tbody></table>
            @endif
            @if(($summary['supplier_advances'] ?? 0) > 0)
                <h2 class="section">Unallocated supplier advance payments</h2>
                <table><tbody><tr><td>Supplier advances</td><td class="num">{{ $money($summary['supplier_advances']) }}</td></tr></tbody></table>
            @endif

        @elseif($filters['report_type'] === 'customers')
            @if($customerReport['mode'] === 'all')
                <table>
                    <thead><tr><th>Customer</th><th class="num">Orders</th><th class="num">Total sales</th><th class="num">Received</th><th class="num">Still to receive</th><th class="num">Old balance</th><th class="num">Total due</th></tr></thead>
                    <tbody>
                        @foreach($customerReport['rows'] as $row)
                            <tr><td>{{ $row->name }}</td><td class="num">{{ number_format($row->order_count) }}</td><td class="num">{{ $money($row->total_sales) }}</td><td class="num">{{ $money($row->received) }}</td><td class="num due">{{ $money($row->still_to_receive) }}</td><td class="num">{{ $money($row->old_balance ?? $row->opening_balance) }}</td><td class="num">{{ $money($row->total_due) }}</td></tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><th>Totals</th><th class="num">{{ number_format($customerReport['totals']['orders']) }}</th><th class="num">{{ $money($customerReport['totals']['sales']) }}</th><th class="num">{{ $money($customerReport['totals']['received']) }}</th><th class="num">{{ $money($customerReport['totals']['still_to_receive']) }}</th><th class="num">{{ $money($customerReport['totals']['old_balance']) }}</th><th class="num">{{ $money($customerReport['totals']['total_due']) }}</th></tr></tfoot>
                </table>
            @else
                @php $statement = $customerReport['statement']; @endphp
                <h2 class="section">{{ $statement['customer']->name }}</h2>
                <table>
                    <thead><tr><th>Order</th><th>Date</th><th class="num">Total</th><th class="num">Received</th><th class="num">Still to receive</th></tr></thead>
                    <tbody>
                        @foreach($statement['orders'] as $order)
                            <tr><td>{{ $order->number }}</td><td>{{ \Carbon\Carbon::parse($order->ordered_at)->format('d M Y') }}</td><td class="num">{{ $money($order->total) }}</td><td class="num">{{ $money($order->received) }}</td><td class="num due">{{ $money($order->still_to_receive) }}</td></tr>
                            @if($filters['show_items'])
                                @foreach($statement['items_by_order']->get($order->id, collect()) as $item)
                                    <tr><td colspan="2">Item: {{ $item->description }}</td><td class="num">{{ number_format($item->quantity) }}</td><td class="num">{{ $money($item->unit_price) }}</td><td class="num">{{ $money($item->line_total) }}</td></tr>
                                @endforeach
                            @endif
                            @foreach($statement['payments_by_order']->get($order->id, collect()) as $payment)
                                <tr><td colspan="4">Payment received · {{ \Carbon\Carbon::parse($payment->paid_at)->format('d M Y') }}{{ $payment->number ? ' · '.$payment->number : '' }}</td><td class="num">{{ $money($payment->amount) }}</td></tr>
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="2">Totals</th><th class="num">{{ $money($customerReport['totals']['sales']) }}</th><th class="num">{{ $money($customerReport['totals']['received']) }}</th><th class="num">{{ $money($customerReport['totals']['still_to_receive']) }}</th></tr></tfoot>
                </table>
                <p class="hint">Old balance: {{ $money($statement['old_balance']) }} · Total due: {{ $money($customerReport['totals']['total_due']) }}</p>
            @endif

        @else
            @if($supplierReport['mode'] === 'all')
                <table>
                    <thead><tr><th>Supplier</th><th class="num">Purchases</th><th class="num">Total purchases</th><th class="num">Paid</th><th class="num">Still to pay</th><th class="num">Old balance</th><th class="num">Total due</th></tr></thead>
                    <tbody>
                        @foreach($supplierReport['rows'] as $row)
                            <tr><td>{{ $row->name }}</td><td class="num">{{ number_format($row->purchase_count) }}</td><td class="num">{{ $money($row->total_purchases) }}</td><td class="num">{{ $money($row->paid) }}</td><td class="num due">{{ $money($row->still_to_pay) }}</td><td class="num">{{ $money($row->opening_balance) }}</td><td class="num">{{ $money($row->total_due) }}</td></tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><th>Totals</th><th class="num">{{ number_format($supplierReport['totals']['purchases']) }}</th><th class="num">{{ $money($supplierReport['totals']['total_purchases']) }}</th><th class="num">{{ $money($supplierReport['totals']['paid']) }}</th><th class="num">{{ $money($supplierReport['totals']['still_to_pay']) }}</th><th class="num">{{ $money($supplierReport['totals']['old_balance']) }}</th><th class="num">{{ $money($supplierReport['totals']['total_due']) }}</th></tr></tfoot>
                </table>
            @else
                @php $statement = $supplierReport['statement']; @endphp
                <h2 class="section">{{ $statement['supplier']->name }}</h2>
                <table>
                    <thead><tr><th>Purchase</th><th>Date</th><th>Description</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Still to pay</th></tr></thead>
                    <tbody>
                        @foreach($statement['purchases'] as $purchase)
                            <tr><td>{{ $purchase->number }}</td><td>{{ \Carbon\Carbon::parse($purchase->purchased_at)->format('d M Y') }}</td><td>{{ $purchase->description }}</td><td class="num">{{ $money($purchase->total) }}</td><td class="num">{{ $money($purchase->paid) }}</td><td class="num due">{{ $money($purchase->still_to_pay) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endif

        <p class="hint">All amounts are in {{ $currencyCode }}.</p>
        <footer class="footer"><div>{{ $companyFooter ?: ($factoryAddress ?? $companyName) }}</div><div>{{ $companyName }}</div></footer>
    </main>
</body>
</html>
