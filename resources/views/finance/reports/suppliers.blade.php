@php
    $money = function ($v) {
        $v = (float) $v;
        return number_format($v, floor($v) == $v ? 0 : 2);
    };
    $totals = $supplierReport['totals'];

    $factoryAddress = ($factoryAddress ?? null) ?: 'Amin Colony Chowk, Kohat Road Peshawar.';
    $phones = ($factoryPhone ?? null)
        ? preg_split('/[\s,\/|]+/', trim($factoryPhone), -1, PREG_SPLIT_NO_EMPTY)
        : ['0321-9022723', '0314-9012177'];

    $isAll = $supplierReport['mode'] === 'all';
    $statement = $isAll ? null : $supplierReport['statement'];
    $docTitle = $isAll ? 'All Suppliers Report' : 'Supplier Statement';
    $fromLabel = \Carbon\Carbon::parse($reportFilters['from'])->format('d M Y');
    $toLabel = \Carbon\Carbon::parse($reportFilters['to'])->format('d M Y');
@endphp

<style>
    @page { size: A4; margin: 12mm; }

    .st { --ink:#111827; --muted:#6b7280; --line:#e5e7eb; --soft:#f6f7f9; --brand:#1f6f3a; --due:#b42318;
          max-width:190mm; margin:0 auto; background:#fff; color:var(--ink);
          font-family:'Segoe UI', Roboto, Arial, Helvetica, sans-serif; font-size:12px; line-height:1.45; padding:12mm 12mm 10mm; }

    .st-top { display:flex; justify-content:space-between; align-items:flex-start; gap:10mm; padding-bottom:5mm; border-bottom:2px solid var(--ink); }
    .st-co { display:flex; gap:3.5mm; align-items:center; }
    .st-logo { width:13mm; height:13mm; border-radius:3mm; background:var(--brand); color:#fff; font-weight:800; font-size:17px; letter-spacing:-1px; display:flex; align-items:center; justify-content:center; }
    .st-coname { font-size:19px; font-weight:700; letter-spacing:.01em; line-height:1.1; }
    .st-cotag { color:var(--muted); font-size:10.5px; margin-top:1mm; }
    .st-doc { text-align:right; }
    .st-doc h1 { margin:0; font-size:22px; font-weight:300; letter-spacing:.14em; text-transform:uppercase; }
    .st-doc .when { color:var(--muted); font-size:11px; margin-top:1mm; }

    .st-info { display:grid; grid-template-columns:1.6fr 1fr 1fr; gap:6mm; padding:5mm 0; }
    .st-info .k { font-size:9.5px; text-transform:uppercase; letter-spacing:.08em; color:var(--muted); }
    .st-info .v { font-size:15px; font-weight:600; margin-top:1mm; }
    .st-info .v.sm { font-size:13px; font-weight:500; }

    .st-kpis { display:grid; grid-template-columns:repeat(5, 1fr); border:1px solid var(--line); border-radius:3mm; overflow:hidden; }
    .st-kpi { padding:3.5mm 4mm; border-right:1px solid var(--line); background:#fff; }
    .st-kpi:last-child { border-right:0; }
    .st-kpi .k { font-size:9.5px; text-transform:uppercase; letter-spacing:.07em; color:var(--muted); }
    .st-kpi .v { font-size:16px; font-weight:700; margin-top:1.2mm; font-variant-numeric:tabular-nums; }
    .st-kpi.due .v { color:var(--due); }
    .st-kpi.total { background:var(--ink); }
    .st-kpi.total .k { color:#cbd0d8; }
    .st-kpi.total .v { color:#fff; }
    .st-hint { color:var(--muted); font-size:10px; margin:2.5mm 0 0; }

    .st-h { display:flex; align-items:center; gap:3mm; margin:7mm 0 3mm; font-size:10.5px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; color:var(--muted); }
    .st-h::after { content:""; flex:1; border-top:1px solid var(--line); }

    .st-order { margin-bottom:5mm; break-inside:avoid; page-break-inside:avoid; }
    .st-ohead { display:flex; justify-content:space-between; align-items:baseline; background:var(--soft); border-left:3px solid var(--brand); padding:2.2mm 3.5mm; border-radius:0 2mm 2mm 0; }
    .st-ohead .no { font-weight:700; font-size:13px; }
    .st-ohead .dt { color:var(--muted); margin-left:2.5mm; }
    .st-ohead .tot { font-weight:700; font-variant-numeric:tabular-nums; }
    .st-badge { display:inline-block; margin-left:2.5mm; padding:.3mm 2.2mm; border-radius:10mm; border:1px solid var(--line); background:#fff; color:var(--muted); font-size:9.5px; font-weight:600; letter-spacing:.04em; text-transform:uppercase; vertical-align:1px; }

    .st-tbl { width:100%; border-collapse:collapse; }
    .st-tbl thead { display:table-header-group; }
    .st-tbl th { text-align:left; font-size:9.5px; font-weight:600; text-transform:uppercase; letter-spacing:.07em; color:var(--muted); padding:2mm 3.5mm; border-bottom:1px solid var(--line); }
    .st-tbl td { padding:2mm 3.5mm; border-bottom:1px solid var(--line); vertical-align:top; }
    .st-tbl .n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
    .st-tbl tr.desc td { color:var(--ink); }
    .st-tbl tr.pay td { color:var(--brand); font-size:11px; background:#fafdfb; }
    .st-tbl tr.pay .n { font-weight:700; }

    .st-osum { display:flex; justify-content:flex-end; gap:8mm; padding:2mm 3.5mm 0; font-size:11px; color:var(--muted); }
    .st-osum b { color:var(--ink); font-variant-numeric:tabular-nums; }
    .st-osum .due b { color:var(--due); }

    .st-all th { text-align:left; background:var(--soft); }
    .st-all th.n, .st-all td.n { text-align:right; }
    .st-all td { padding:2.2mm 3.5mm; }
    .st-all tr.owes td.dueamt { color:var(--due); font-weight:600; }
    .st-all tfoot { display:table-row-group; }
    .st-all tfoot td { font-weight:700; border-top:2px solid var(--ink); border-bottom:0; background:var(--soft); }

    .st-empty { text-align:center; color:var(--muted); padding:12mm 0; border:1px dashed var(--line); border-radius:3mm; }

    .st-sum { margin:6mm 0 0 auto; width:84mm; break-inside:avoid; }
    .st-sum .r { display:flex; justify-content:space-between; padding:1.6mm 0; border-bottom:1px solid var(--line); font-variant-numeric:tabular-nums; }
    .st-sum .r span:first-child { color:var(--muted); }
    .st-sum .r.grand { border:0; margin-top:1.5mm; padding:3mm 3.5mm; background:var(--ink); color:#fff; border-radius:2mm; font-size:14px; font-weight:700; }
    .st-sum .r.grand span:first-child { color:#fff; }

    .st-foot { margin-top:10mm; padding-top:3mm; border-top:1px solid var(--line); display:flex; justify-content:space-between; gap:8mm; font-size:10px; color:var(--muted); }

    @media screen {
        .st { box-shadow:0 2px 16px rgba(0,0,0,.12); border-radius:2mm; margin-bottom:18px; }
    }
    @media (max-width: 900px) {
        .st-kpis { grid-template-columns:repeat(2, 1fr); }
        .st-info { grid-template-columns:1fr; }
    }
    @media print {
        .st { max-width:none; padding:0; box-shadow:none; }
        .st, .st * { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .st-kpis { grid-template-columns:repeat(5, 1fr); }
        .st-info { grid-template-columns:1.6fr 1fr 1fr; }
    }
</style>

<div class="st">

    <div class="st-top">
        <div class="st-co">
            <div class="st-logo">{{ collect(preg_split('/\s+/', trim($companyName)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') ?: 'CO' }}</div>
            <div>
                <div class="st-coname">{{ $companyName }}</div>
                <div class="st-cotag">Deal in corrugated cartons &amp; sheets</div>
            </div>
        </div>
        <div class="st-doc">
            <h1>{{ $docTitle }}</h1>
            <div class="when">Generated {{ now()->format('d M Y, H:i') }}</div>
        </div>
    </div>

    <div class="st-info">
        <div>
            <div class="k">{{ $isAll ? 'Report for' : 'Supplier' }}</div>
            <div class="v">{{ $isAll ? 'All suppliers' : $statement['supplier']->name }}</div>
        </div>
        <div>
            <div class="k">Period</div>
            <div class="v sm">{{ $fromLabel }} – {{ $toLabel }}</div>
        </div>
        <div>
            <div class="k">Purchases in period</div>
            <div class="v sm">{{ number_format($totals['purchases']) }}</div>
        </div>
    </div>

    @if($isAll)

        <div class="st-h">Supplier balances</div>

        @if($supplierReport['rows']->isEmpty())
            <div class="st-empty">No supplier purchases found for this period.</div>
        @else
            <table class="st-tbl st-all">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th class="n">Purchases</th>
                        <th class="n">Total purchases</th>
                        <th class="n">Paid</th>
                        <th class="n">Still to pay</th>
                        <th class="n">Old balance</th>
                        <th class="n">Total due</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($supplierReport['rows'] as $row)
                        <tr @class(['owes' => (float) $row->still_to_pay > 0])>
                            <td>{{ $row->name }}</td>
                            <td class="n">{{ number_format($row->purchase_count) }}</td>
                            <td class="n">{{ $money($row->total_purchases) }}</td>
                            <td class="n">{{ $money($row->paid) }}</td>
                            <td class="n dueamt">{{ $money($row->still_to_pay) }}</td>
                            <td class="n">{{ $money($row->opening_balance) }}</td>
                            <td class="n"><strong>{{ $money($row->total_due) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>Totals</td>
                        <td class="n">{{ number_format($totals['purchases']) }}</td>
                        <td class="n">{{ $money($totals['total_purchases']) }}</td>
                        <td class="n">{{ $money($totals['paid']) }}</td>
                        <td class="n">{{ $money($totals['still_to_pay']) }}</td>
                        <td class="n">{{ $money($totals['old_balance']) }}</td>
                        <td class="n">{{ $money($totals['total_due']) }}</td>
                    </tr>
                </tfoot>
            </table>
            <p class="st-hint">Old balance is what we already owed the supplier before the start date. Total due = Old balance + Still to pay.</p>
        @endif

    @else

        <div class="st-kpis">
            <div class="st-kpi"><div class="k">Total purchases</div><div class="v">{{ $money($totals['total_purchases']) }}</div></div>
            <div class="st-kpi"><div class="k">Paid</div><div class="v">{{ $money($totals['paid']) }}</div></div>
            <div class="st-kpi due"><div class="k">Still to pay</div><div class="v">{{ $money($totals['still_to_pay']) }}</div></div>
            <div class="st-kpi"><div class="k">Old balance</div><div class="v">{{ $money($totals['old_balance']) }}</div></div>
            <div class="st-kpi total"><div class="k">Total due</div><div class="v">{{ $money($totals['total_due']) }}</div></div>
        </div>
        <p class="st-hint">Old balance is what we already owed this supplier before {{ $fromLabel }}. Total due = Old balance + Still to pay.</p>

        <div class="st-h">Purchase details</div>

        @forelse($statement['purchases'] as $purchase)
            @php
                $payments = $statement['payments_by_purchase']->get($purchase->id, collect());
                $hasBody = !empty($purchase->description) || $payments->isNotEmpty();
            @endphp

            <div class="st-order">
                <div class="st-ohead">
                    <div>
                        <span class="no">Purchase {{ $purchase->number }}</span>
                        <span class="dt">{{ \Carbon\Carbon::parse($purchase->purchased_at)->format('d M Y') }}</span>
                        @if(!empty($purchase->status))
                            <span class="st-badge">{{ $purchase->status }}</span>
                        @endif
                    </div>
                    <div class="tot">{{ $money($purchase->total) }}</div>
                </div>

                @if($hasBody)
                    <table class="st-tbl">
                        <tbody>
                            @if(!empty($purchase->description))
                                <tr class="desc"><td colspan="2">{{ $purchase->description }}</td></tr>
                            @endif
                            @foreach($payments as $payment)
                                <tr class="pay">
                                    <td>Payment made · {{ \Carbon\Carbon::parse($payment->paid_at)->format('d M Y') }}@if($payment->number) · {{ $payment->number }}@endif</td>
                                    <td class="n">{{ $money($payment->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                <div class="st-osum">
                    <span>Paid <b>{{ $money($purchase->paid) }}</b></span>
                    <span class="{{ (float) $purchase->still_to_pay > 0 ? 'due' : '' }}">Still to pay <b>{{ $money($purchase->still_to_pay) }}</b></span>
                </div>
            </div>
        @empty
            <div class="st-empty">No purchases found for this supplier in this period.</div>
        @endforelse

        @if($statement['purchases']->isNotEmpty())
            <div class="st-sum">
                <div class="r"><span>Total purchases</span><span>{{ $money($totals['total_purchases']) }}</span></div>
                <div class="r"><span>Paid</span><span>{{ $money($totals['paid']) }}</span></div>
                <div class="r"><span>Still to pay (this period)</span><span>{{ $money($totals['still_to_pay']) }}</span></div>
                <div class="r"><span>Old balance</span><span>{{ $money($totals['old_balance']) }}</span></div>
                <div class="r grand"><span>Total due</span><span>{{ $money($totals['total_due']) }}</span></div>
            </div>
        @endif

    @endif

    <div class="st-foot">
        <div>{{ $factoryAddress }}</div>
        <div>{{ implode('  ·  ', array_slice($phones, 0, 2)) }}</div>
    </div>

</div>
