@php
    $reportTitles = ['summary' => 'Overall summary', 'customers' => 'Customer report', 'suppliers' => 'Supplier report'];
    $reportTitle = $reportTitles[$filters['report_type']];
    $type = $filters['report_type'];

    $isCustomerAll = $type === 'customers' && $customerReport['mode'] === 'all';
    $isCustomerOne = $type === 'customers' && $customerReport['mode'] !== 'all';
    $isSupplierAll = $type === 'suppliers' && $supplierReport['mode'] === 'all';
    $isSupplierOne = $type === 'suppliers' && $supplierReport['mode'] !== 'all';

    $money = function ($v) {
        $v = (float) $v;
        return number_format($v, floor($v) == $v ? 0 : 2);
    };
    $plain = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');

    $fromLabel = \Carbon\Carbon::parse($filters['from'])->format('d M Y');
    $toLabel = \Carbon\Carbon::parse($filters['to'])->format('d M Y');

    if ($isCustomerOne) { $partyLabel = 'Customer'; $partyName = $customerReport['statement']['customer']->name; }
    elseif ($isCustomerAll) { $partyLabel = 'Report for'; $partyName = 'All customers'; }
    elseif ($isSupplierOne) { $partyLabel = 'Supplier'; $partyName = $supplierReport['statement']['supplier']->name; }
    elseif ($isSupplierAll) { $partyLabel = 'Report for'; $partyName = 'All suppliers'; }
    else { $partyLabel = 'Report for'; $partyName = 'All customers and suppliers'; }

    $isWide = $isCustomerAll || $type === 'suppliers';
    $footerAddress = $factoryAddress ?? null;
    $footerPhones = ($factoryPhone ?? null)
        ? implode('  ·  ', array_slice(preg_split('/[\s,\/|]+/', trim($factoryPhone), -1, PREG_SPLIT_NO_EMPTY), 0, 2))
        : null;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $companyName }} · {{ $reportTitle }}</title>
    <link href="{{ parse_url(asset('css/fonts.css'), PHP_URL_PATH) }}" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        :root { --ink:#111827; --muted:#6b7280; --line:#e5e7eb; --soft:#f6f7f9; --brand:#1f6f3a; --due:#b42318; }
        body { margin:0; color:var(--ink); font:12px/1.45 'Segoe UI', Roboto, Arial, Helvetica, sans-serif; background:#eef1f5; }

        .toolbar { position:sticky; top:0; display:flex; justify-content:flex-end; gap:10px; padding:12px 20px; background:#fff; border-bottom:1px solid #d6dbe2; z-index:3; }
        .toolbar button, .toolbar a { border:0; border-radius:6px; padding:9px 14px; background:var(--ink); color:#fff; text-decoration:none; font:inherit; cursor:pointer; }
        .toolbar a { background:#fff; color:var(--ink); border:1px solid #cfd5dd; }

        .sheet { width:210mm; min-height:297mm; margin:18px auto; padding:14mm; background:#fff; box-shadow:0 4px 18px #0002; }
        body.wide .sheet { width:297mm; min-height:210mm; }

        /* Header */
        .top { display:flex; justify-content:space-between; align-items:flex-start; gap:10mm; padding-bottom:5mm; border-bottom:2px solid var(--ink); }
        .co { display:flex; gap:3.5mm; align-items:center; }
        .logo { width:13mm; height:13mm; border-radius:3mm; background:var(--brand); color:#fff; font-weight:800; font-size:17px; letter-spacing:-1px; display:flex; align-items:center; justify-content:center; text-transform:uppercase; }
        .coname { font-size:19px; font-weight:700; line-height:1.1; }
        .cotag { color:var(--muted); font-size:10.5px; margin-top:1mm; }
        .doc { text-align:right; }
        .doc h1 { margin:0; font-size:21px; font-weight:300; letter-spacing:.14em; text-transform:uppercase; }
        .doc .when { color:var(--muted); font-size:11px; margin-top:1mm; }

        .info { display:grid; grid-template-columns:1.6fr 1fr 1fr; gap:6mm; padding:5mm 0; }
        .info .k { font-size:9.5px; text-transform:uppercase; letter-spacing:.08em; color:var(--muted); }
        .info .v { font-size:15px; font-weight:600; margin-top:1mm; }
        .info .v.sm { font-size:13px; font-weight:500; }

        /* KPI strip */
        .kpis { display:grid; grid-template-columns:repeat(5, 1fr); border:1px solid var(--line); border-radius:3mm; overflow:hidden; }
        .kpi { padding:3.5mm 4mm; border-right:1px solid var(--line); }
        .kpi:last-child { border-right:0; }
        .kpi .k { font-size:9.5px; text-transform:uppercase; letter-spacing:.07em; color:var(--muted); }
        .kpi .v { font-size:16px; font-weight:700; margin-top:1.2mm; font-variant-numeric:tabular-nums; }
        .kpi.due .v { color:var(--due); }
        .kpi.total { background:var(--ink); }
        .kpi.total .k { color:#cbd0d8; }
        .kpi.total .v { color:#fff; }
        .hint { color:var(--muted); font-size:10px; margin:2.5mm 0 0; }

        .h { display:flex; align-items:center; gap:3mm; margin:7mm 0 3mm; font-size:10.5px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; color:var(--muted); }
        .h::after { content:""; flex:1; border-top:1px solid var(--line); }

        /* Tables */
        table { width:100%; border-collapse:collapse; }
        thead { display:table-header-group; }
        th, td { padding:2.2mm 3.5mm; border-bottom:1px solid var(--line); text-align:left; vertical-align:top; }
        th { font-size:9.5px; font-weight:600; text-transform:uppercase; letter-spacing:.07em; color:var(--muted); }
        .list th { background:var(--soft); }
        .num { text-align:right !important; white-space:nowrap; font-variant-numeric:tabular-nums; }
        .list tr.owes td.dueamt { color:var(--due); font-weight:600; }
        .list tfoot { display:table-row-group; }
        .list.dense th, .list.dense td { padding:1.1mm 3mm; font-size:11px; }
        .list.dense .urdu { line-height:1.6; }
        .list tfoot td, .list tfoot th { font-weight:700; border-top:2px solid var(--ink); border-bottom:0; background:var(--soft); color:var(--ink); font-size:12px; text-transform:none; letter-spacing:0; }

        /* Summary ledger */
        .ledger { margin-bottom:6mm; break-inside:avoid; page-break-inside:avoid; }
        .ledger-head { background:var(--soft); border-left:3px solid var(--brand); padding:2.2mm 3.5mm; font-weight:700; font-size:13px; border-radius:0 2mm 2mm 0; }
        .ledger td.d { color:var(--muted); font-size:11px; }
        .ledger tr.still td { background:#fff4f2; font-weight:700; }
        .ledger tr.still td.num { color:var(--due); }

        /* Order / purchase blocks */
        .block { margin-bottom:5mm; break-inside:avoid; page-break-inside:avoid; }
        .bhead { display:flex; justify-content:space-between; align-items:baseline; background:var(--soft); border-left:3px solid var(--brand); padding:2.2mm 3.5mm; border-radius:0 2mm 2mm 0; }
        .bhead .no { font-weight:700; font-size:13px; }
        .bhead .dt { color:var(--muted); margin-left:2.5mm; }
        .bhead .tot { font-weight:700; font-variant-numeric:tabular-nums; }
        .badge { display:inline-block; margin-left:2.5mm; padding:.3mm 2.2mm; border-radius:10mm; border:1px solid var(--line); background:#fff; color:var(--muted); font-size:9.5px; font-weight:600; letter-spacing:.04em; text-transform:uppercase; vertical-align:1px; }
        .detail { color:var(--muted); font-size:10.5px; margin-top:.5mm; }
        tr.adj td { color:var(--muted); font-style:italic; }
        tr.note td { color:var(--muted); font-size:10.5px; }
        tr.pay td { color:var(--brand); font-size:11px; background:#fafdfb; }
        tr.pay td.num { font-weight:700; }
        .osum { display:flex; justify-content:flex-end; gap:8mm; padding:2mm 3.5mm 0; font-size:11px; color:var(--muted); }
        .osum b { color:var(--ink); font-variant-numeric:tabular-nums; }
        .osum .due b { color:var(--due); }

        /* Closing summary */
        .sum { margin:6mm 0 0 auto; width:84mm; break-inside:avoid; }
        .sum .r { display:flex; justify-content:space-between; padding:1.6mm 0; border-bottom:1px solid var(--line); font-variant-numeric:tabular-nums; }
        .sum .r span:first-child { color:var(--muted); }
        .sum .r.grand { border:0; margin-top:1.5mm; padding:3mm 3.5mm; background:var(--ink); color:#fff; border-radius:2mm; font-size:14px; font-weight:700; }
        .sum .r.grand span:first-child { color:#fff; }

        .empty { padding:12mm 0; text-align:center; color:var(--muted); border:1px dashed var(--line); border-radius:3mm; }
        .urdu { font-family:"Noto Nastaliq Urdu", "Noto Naskh Arabic", Tahoma, "Segoe UI", Arial, sans-serif; line-height:1.9; }

        .footer { margin-top:10mm; padding-top:3mm; border-top:1px solid var(--line); display:flex; justify-content:space-between; gap:8mm; font-size:10px; color:var(--muted); }

        @page { size:A4 portrait; margin:12mm; @bottom-center { content:"Page " counter(page) " of " counter(pages) " · Computer generated report"; color:#697586; font:9px Arial, sans-serif; } }
        @page wide { size:A4 landscape; margin:12mm; @bottom-center { content:"Page " counter(page) " of " counter(pages) " · Computer generated report"; color:#697586; font:9px Arial, sans-serif; } }
        body.wide { page:wide; }

        @media print {
            body { background:#fff; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
            .toolbar { display:none !important; }
            .sheet, body.wide .sheet { width:auto; min-height:0; margin:0; padding:0; box-shadow:none; }
            tr { break-inside:avoid; page-break-inside:avoid; }
        }
    </style>
</head>
<body @class(['wide' => $isWide])>

    <div class="toolbar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
        <a href="{{ url('/?'.http_build_query(['page_name'=>'reports'] + $filters)) }}">Back to reports</a>
    </div>

    <main class="sheet">

        <header class="top">
            <div class="co">
                <div class="logo" aria-label="Company logo area">{{ mb_substr($companyName, 0, 2) }}</div>
                <div>
                    <div class="coname">{{ $companyName }}</div>
                    <div class="cotag">{{ $reportTitle }}</div>
                </div>
            </div>
            <div class="doc">
                <h1>
                    @if($isCustomerOne) Customer Statement
                    @elseif($isSupplierOne) Supplier Statement
                    @elseif($isCustomerAll) All Customers
                    @elseif($isSupplierAll) All Suppliers
                    @else Overall Summary
                    @endif
                </h1>
                <div class="when">Printed {{ $printedAt->format('d M Y, H:i') }}</div>
            </div>
        </header>

        <section class="info">
            <div>
                <div class="k">{{ $partyLabel }}</div>
                <div class="v urdu">{{ $partyName }}</div>
            </div>
            <div>
                <div class="k">Period</div>
                <div class="v sm">{{ $fromLabel }} – {{ $toLabel }}</div>
            </div>
            <div>
                <div class="k">{{ $type === 'suppliers' ? 'Purchases in period' : ($type === 'customers' ? 'Orders in period' : 'Report') }}</div>
                <div class="v sm">
                    @if($type === 'customers') {{ number_format($customerReport['totals']['orders']) }}
                    @elseif($type === 'suppliers') {{ number_format($supplierReport['totals']['purchases']) }}
                    @else Sales &amp; purchases
                    @endif
                </div>
            </div>
        </section>

        {{-- ============ OVERALL SUMMARY ============ --}}
        @if($type === 'summary')

            <div class="ledger">
                <div class="ledger-head">Sales</div>
                <table>
                    <tbody>
                        <tr><td>Total sales</td><td class="d">Orders placed during this period.</td><td class="num">{{ $money($summary['sales_owed']) }}</td></tr>
                        <tr><td>Received</td><td class="d">Payments linked to these orders, including payments made later.</td><td class="num">{{ $money($summary['sales_received']) }}</td></tr>
                        <tr class="still"><td>Still to receive</td><td class="d">What remains unpaid on these orders.</td><td class="num">{{ $money($summary['sales_remaining']) }}</td></tr>
                        <tr><td>Old balance (from before this period)</td><td class="d">What customers already owed before the start date.</td><td class="num">{{ $money($summary['customer_opening_balances']) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="ledger">
                <div class="ledger-head">Purchases</div>
                <table>
                    <tbody>
                        <tr><td>Total purchases</td><td class="d">Purchases made during this period.</td><td class="num">{{ $money($summary['purchases_owed']) }}</td></tr>
                        <tr><td>Paid</td><td class="d">Payments linked to these purchases, including payments made later.</td><td class="num">{{ $money($summary['purchases_paid']) }}</td></tr>
                        <tr class="still"><td>Still to pay</td><td class="d">What remains unpaid on these purchases.</td><td class="num">{{ $money($summary['purchases_remaining']) }}</td></tr>
                        <tr><td>Old balance (from before this period)</td><td class="d">What we already owed suppliers before the start date.</td><td class="num">{{ $money($summary['supplier_opening_balances']) }}</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="hint">All amounts are in PKR.</p>

        {{-- ============ ALL CUSTOMERS ============ --}}
        @elseif($isCustomerAll)

            @if($customerReport['rows']->isEmpty())
                <div class="empty">No customer orders found for this period.</div>
            @else
                <table @class(['list', 'dense' => $customerReport['rows']->count() > 40])>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th class="num">Orders</th>
                            <th class="num">Total sales</th>
                            <th class="num">Received</th>
                            <th class="num">Still to receive</th>
                            <th class="num">Old balance</th>
                            <th class="num">Total due</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($customerReport['rows'] as $row)
                            <tr @class(['owes' => (float) $row->still_to_receive > 0])>
                                <td class="urdu">{{ $row->name }}</td>
                                <td class="num">{{ number_format($row->order_count) }}</td>
                                <td class="num">{{ $money($row->total_sales) }}</td>
                                <td class="num">{{ $money($row->received) }}</td>
                                <td class="num dueamt">{{ $money($row->still_to_receive) }}</td>
                                <td class="num">{{ $money($row->opening_balance) }}</td>
                                <td class="num"><strong>{{ $money($row->total_due) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Totals</th>
                            <th class="num">{{ number_format($customerReport['totals']['orders']) }}</th>
                            <th class="num">{{ $money($customerReport['totals']['sales']) }}</th>
                            <th class="num">{{ $money($customerReport['totals']['received']) }}</th>
                            <th class="num">{{ $money($customerReport['totals']['still_to_receive']) }}</th>
                            <th class="num">{{ $money($customerReport['totals']['old_balance']) }}</th>
                            <th class="num">{{ $money($customerReport['totals']['total_due']) }}</th>
                        </tr>
                    </tfoot>
                </table>
                <p class="hint">Old balance is what the customer already owed before the start date. Total due = Old balance + Still to receive.</p>
            @endif

        {{-- ============ ONE CUSTOMER ============ --}}
        @elseif($isCustomerOne)

            @php $statement = $customerReport['statement']; $t = $customerReport['totals']; @endphp

            <div class="kpis">
                <div class="kpi"><div class="k">Total sales</div><div class="v">{{ $money($t['sales']) }}</div></div>
                <div class="kpi"><div class="k">Received</div><div class="v">{{ $money($t['received']) }}</div></div>
                <div class="kpi due"><div class="k">Still to receive</div><div class="v">{{ $money($t['still_to_receive']) }}</div></div>
                <div class="kpi"><div class="k">Old balance</div><div class="v">{{ $money($t['old_balance']) }}</div></div>
                <div class="kpi total"><div class="k">Total due</div><div class="v">{{ $money($t['total_due']) }}</div></div>
            </div>
            <p class="hint">Old balance is what the customer already owed before {{ $fromLabel }}. Total due = Old balance + Still to receive.</p>

            <div class="h">Order details</div>

            @forelse($statement['orders'] as $order)
                @php
                    $items = $filters['show_items'] ? $statement['items_by_order']->get($order->id, collect()) : collect();
                    $payments = $statement['payments_by_order']->get($order->id, collect());
                    $difference = round((float) $order->total - (float) $items->sum('line_total'), 2);
                @endphp
                <section class="block">
                    <div class="bhead">
                        <div><span class="no">Order {{ $order->number }}</span><span class="dt">{{ \Carbon\Carbon::parse($order->ordered_at)->format('d M Y') }}</span></div>
                        <div class="tot">{{ $money($order->total) }}</div>
                    </div>

                    @if($filters['show_items'] || $payments->isNotEmpty() || !empty($order->notes))
                        <table>
                            @if($filters['show_items'])
                                <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead>
                            @endif
                            <tbody>
                                @if($filters['show_items'])
                                    @forelse($items as $item)
                                        @php
                                            $size = ($item->length || $item->width || $item->height)
                                                ? ($item->length ?? '—') . ' × ' . ($item->width ?? '—') . ' × ' . ($item->height ?? '—') . ' ' . $item->unit
                                                : null;
                                            $nk = ($item->nali !== null || $item->kat !== null)
                                                ? 'Nali (نالی): ' . $plain($item->nali) . ' · Kat (کاٹ): ' . $plain($item->kat)
                                                : null;
                                            $details = collect([
                                                $item->product_name ? $item->product_type : null,
                                                $item->paper_type, $item->paper_grade, $size, $nk, $item->notes,
                                            ])->filter()->implode(' · ');
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong class="urdu">{{ $item->product_name ?: $item->product_type }}</strong>
                                                @if($details !== '')<div class="detail urdu">{{ $details }}</div>@endif
                                            </td>
                                            <td class="num">{{ number_format($item->quantity) }}</td>
                                            <td class="num">{{ isset($item->unit_price) ? number_format((float) $item->unit_price, 0) : '—' }}</td>
                                            <td class="num">{{ $money($item->line_total) }}</td>
                                        </tr>
                                    @empty
                                        <tr class="note"><td colspan="4">No items recorded.</td></tr>
                                    @endforelse

                                    @if($items->isNotEmpty() && abs($difference) >= 0.01)
                                        <tr class="adj"><td colspan="3">Other charges / discount</td><td class="num">{{ $money($difference) }}</td></tr>
                                    @endif
                                @endif

                                @if(!empty($order->notes))
                                    <tr class="note"><td colspan="4">Note: {{ $order->notes }}</td></tr>
                                @endif

                                @foreach($payments as $payment)
                                    <tr class="pay">
                                        <td colspan="3">Payment received · {{ \Carbon\Carbon::parse($payment->paid_at)->format('d M Y') }}@if($payment->number) · {{ $payment->number }}@endif</td>
                                        <td class="num">{{ $money($payment->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <div class="osum">
                        <span>Received <b>{{ $money($order->received) }}</b></span>
                        <span class="{{ (float) $order->still_to_receive > 0 ? 'due' : '' }}">Still to receive <b>{{ $money($order->still_to_receive) }}</b></span>
                    </div>
                </section>
            @empty
                <div class="empty">No orders found for this customer in this period.</div>
            @endforelse

            @if($statement['orders']->isNotEmpty())
                <div class="sum">
                    <div class="r"><span>Total sales</span><span>{{ $money($t['sales']) }}</span></div>
                    <div class="r"><span>Received</span><span>{{ $money($t['received']) }}</span></div>
                    <div class="r"><span>Still to receive (this period)</span><span>{{ $money($t['still_to_receive']) }}</span></div>
                    <div class="r"><span>Old balance</span><span>{{ $money($t['old_balance']) }}</span></div>
                    <div class="r grand"><span>Total due</span><span>{{ $money($t['total_due']) }}</span></div>
                </div>
            @endif

        {{-- ============ ALL SUPPLIERS ============ --}}
        @elseif($isSupplierAll)

            @if($supplierReport['rows']->isEmpty())
                <div class="empty">No supplier purchases found for this period.</div>
            @else
                <table @class(['list', 'dense' => $supplierReport['rows']->count() > 40])>
                    <thead>
                        <tr>
                            <th>Supplier</th>
                            <th class="num">Purchases</th>
                            <th class="num">Total purchases</th>
                            <th class="num">Paid</th>
                            <th class="num">Still to pay</th>
                            <th class="num">Old balance</th>
                            <th class="num">Total due</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($supplierReport['rows'] as $row)
                            <tr @class(['owes' => (float) $row->still_to_pay > 0])>
                                <td class="urdu">{{ $row->name }}</td>
                                <td class="num">{{ number_format($row->purchase_count) }}</td>
                                <td class="num">{{ $money($row->total_purchases) }}</td>
                                <td class="num">{{ $money($row->paid) }}</td>
                                <td class="num dueamt">{{ $money($row->still_to_pay) }}</td>
                                <td class="num">{{ $money($row->opening_balance) }}</td>
                                <td class="num"><strong>{{ $money($row->total_due) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Totals</th>
                            <th class="num">{{ number_format($supplierReport['totals']['purchases']) }}</th>
                            <th class="num">{{ $money($supplierReport['totals']['total_purchases']) }}</th>
                            <th class="num">{{ $money($supplierReport['totals']['paid']) }}</th>
                            <th class="num">{{ $money($supplierReport['totals']['still_to_pay']) }}</th>
                            <th class="num">{{ $money($supplierReport['totals']['old_balance']) }}</th>
                            <th class="num">{{ $money($supplierReport['totals']['total_due']) }}</th>
                        </tr>
                    </tfoot>
                </table>
                <p class="hint">Old balance is what we already owed the supplier before the start date. Total due = Old balance + Still to pay.</p>
            @endif

        {{-- ============ ONE SUPPLIER ============ --}}
        @else

            @php $statement = $supplierReport['statement']; $t = $supplierReport['totals']; @endphp

            <div class="kpis">
                <div class="kpi"><div class="k">Total purchases</div><div class="v">{{ $money($t['total_purchases']) }}</div></div>
                <div class="kpi"><div class="k">Paid</div><div class="v">{{ $money($t['paid']) }}</div></div>
                <div class="kpi due"><div class="k">Still to pay</div><div class="v">{{ $money($t['still_to_pay']) }}</div></div>
                <div class="kpi"><div class="k">Old balance</div><div class="v">{{ $money($t['old_balance']) }}</div></div>
                <div class="kpi total"><div class="k">Total due</div><div class="v">{{ $money($t['total_due']) }}</div></div>
            </div>
            <p class="hint">Old balance is what we already owed this supplier before {{ $fromLabel }}. Total due = Old balance + Still to pay.</p>

            <div class="h">Purchase details</div>

            @forelse($statement['purchases'] as $purchase)
                @php $payments = $statement['payments_by_purchase']->get($purchase->id, collect()); @endphp
                <section class="block">
                    <div class="bhead">
                        <div>
                            <span class="no">Purchase {{ $purchase->number }}</span>
                            <span class="dt">{{ \Carbon\Carbon::parse($purchase->purchased_at)->format('d M Y') }}</span>
                            @if(!empty($purchase->status))<span class="badge">{{ $purchase->status }}</span>@endif
                        </div>
                        <div class="tot">{{ $money($purchase->total) }}</div>
                    </div>

                    @if(!empty($purchase->description) || $payments->isNotEmpty())
                        <table>
                            <tbody>
                                @if(!empty($purchase->description))
                                    <tr><td colspan="2" class="urdu">{{ $purchase->description }}</td></tr>
                                @endif
                                @foreach($payments as $payment)
                                    <tr class="pay">
                                        <td>Payment made · {{ \Carbon\Carbon::parse($payment->paid_at)->format('d M Y') }}@if($payment->number) · {{ $payment->number }}@endif</td>
                                        <td class="num">{{ $money($payment->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <div class="osum">
                        <span>Paid <b>{{ $money($purchase->paid) }}</b></span>
                        <span class="{{ (float) $purchase->still_to_pay > 0 ? 'due' : '' }}">Still to pay <b>{{ $money($purchase->still_to_pay) }}</b></span>
                    </div>
                </section>
            @empty
                <div class="empty">No purchases found for this supplier in this period.</div>
            @endforelse

            @if($statement['purchases']->isNotEmpty())
                <div class="sum">
                    <div class="r"><span>Total purchases</span><span>{{ $money($t['total_purchases']) }}</span></div>
                    <div class="r"><span>Paid</span><span>{{ $money($t['paid']) }}</span></div>
                    <div class="r"><span>Still to pay (this period)</span><span>{{ $money($t['still_to_pay']) }}</span></div>
                    <div class="r"><span>Old balance</span><span>{{ $money($t['old_balance']) }}</span></div>
                    <div class="r grand"><span>Total due</span><span>{{ $money($t['total_due']) }}</span></div>
                </div>
            @endif

        @endif

        <footer class="footer">
            <div>{{ $footerAddress ?: $companyName }}</div>
            <div>{{ $footerPhones ?: 'Computer generated report' }}</div>
        </footer>
    </main>

    <script>
        if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
            window.addEventListener('load', () => document.fonts.ready.then(() => window.print()));
        }
    </script>
</body>
</html>
