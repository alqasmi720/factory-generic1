<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $purchase->number }} · {{ $companyName }}</title>
    <style>
        @page { size: A4; margin: 16mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #202733; background: #eef1f5; font: 14px/1.5 Arial, Helvetica, sans-serif; }
        .toolbar { max-width: 210mm; margin: 14px auto; display: flex; align-items: center; justify-content: center; gap: 12px; color: #5b6472; }
        .toolbar button { border: 0; border-radius: 6px; padding: 10px 16px; background: #245c47; color: #fff; font-weight: 700; cursor: pointer; }
        .sheet { max-width: 210mm; min-height: 260mm; margin: 0 auto 24px; padding: 16mm; background: #fff; box-shadow: 0 5px 24px #17203320; }
        .header { display: flex; justify-content: space-between; gap: 20px; padding: 0 0 20px; border-bottom: 3px solid #245c47; }
        .company { font-size: 22px; font-weight: 700; color: #173b30; }
        .muted { color: #6b7280; }
        h1 { margin: 0 0 5px; font-size: 23px; letter-spacing: .02em; }
        .summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin: 20px 0; }
        .summary-card { padding: 13px 15px; border: 1px solid #dfe4e8; border-radius: 8px; }
        .summary-card .label { color: #657080; font-size: 11px; text-transform: uppercase; letter-spacing: .07em; }
        .summary-card .value { margin-top: 4px; font-size: 18px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .details { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; padding: 18px 0 22px; }
        .field-label { display: block; margin-bottom: 3px; color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; }
        .section-title { margin: 20px 0 8px; font-size: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 10px; border-bottom: 1px solid #e1e5e9; text-align: left; }
        th { background: #f0f2f4; color: #3e4856; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .total-row td { border-top: 2px solid #303a46; font-weight: 700; }
        .notes { margin-top: 20px; padding: 12px 14px; border: 1px solid #e1e5e9; border-radius: 7px; white-space: pre-wrap; }
        footer { margin-top: 30px; padding-top: 10px; border-top: 1px solid #dfe4e8; color: #7a8390; font-size: 11px; display: flex; justify-content: space-between; }
        @media print {
            body { background: #fff; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .toolbar { display: none !important; }
            .sheet { max-width: none; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            thead { display: table-header-group; }
            tr, .summary-card, .details { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    @if($autoprint)
        <div class="toolbar">
            <button type="button" onclick="window.print()">Print / Save as PDF</button>
            <span>Choose “Save as PDF” as the printer.</span>
        </div>
    @endif

    <main class="sheet">
        <header class="header">
            <div>
                @if($companyLogoUrl)<img src="{{ $companyLogoUrl }}" alt="" style="max-height:60px;max-width:160px;object-fit:contain;display:block;margin-bottom:8px">@endif
                <div class="company">{{ $companyName }}</div>
                @if($companyTagline)<div class="tagline">{{ $companyTagline }}</div>@endif
                @if($companyAddress)<div class="muted">{{ $companyAddress }}</div>@endif
                @if($companyPhone)<div class="muted">{{ $companyPhone }}</div>@endif
                @if($companyEmail)<div class="muted">{{ $companyEmail }}</div>@endif
            </div>
            <div style="text-align:right">
                <h1>Purchase record</h1>
                <strong>{{ $purchase->number }}</strong>
                <div class="muted">Printed {{ $printedAt->format('d M Y, h:i A') }}</div>
            </div>
        </header>

        <section class="summary" aria-label="Purchase totals">
            <div class="summary-card"><div class="label">Purchase total</div><div class="value">{{ $currencyCode }} {{ number_format((float) $purchase->total, 2) }}</div></div>
            <div class="summary-card"><div class="label">Paid</div><div class="value">{{ $currencyCode }} {{ number_format($paid, 2) }}</div></div>
            <div class="summary-card"><div class="label">Still to pay</div><div class="value">{{ $currencyCode }} {{ number_format($remaining, 2) }}</div></div>
        </section>

        <section class="details">
            <div><span class="field-label">Supplier</span><strong>{{ $supplier->name }}</strong>@if($supplier->code)<div class="muted">{{ $supplier->code }}</div>@endif</div>
            <div><span class="field-label">Purchase date</span><strong>{{ $purchase->purchased_at->format('d M Y') }}</strong></div>
            <div style="grid-column:1 / -1"><span class="field-label">Description</span><strong>{{ $purchase->description }}</strong></div>
            <div><span class="field-label">Status</span><strong>{{ $purchase->status }}</strong></div>
        </section>

        <h2 class="section-title">Payments for this purchase</h2>
        <table>
            <thead><tr><th>Payment number</th><th>Date</th><th>Method</th><th>Reference</th><th class="num">Amount</th></tr></thead>
            <tbody>
                @forelse($payments as $payment)
                    <tr>
                        <td>{{ $payment->number }}</td>
                        <td>{{ \Carbon\Carbon::parse($payment->paid_at)->format('d M Y, h:i A') }}</td>
                        <td>{{ $payment->method }}</td>
                        <td>{{ $payment->reference ?: '—' }}</td>
                        <td class="num">{{ $currencyCode }} {{ number_format((float) $payment->allocated_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No payments recorded for this purchase.</td></tr>
                @endforelse
                <tr class="total-row"><td colspan="4">Total paid</td><td class="num">{{ $currencyCode }} {{ number_format($paid, 2) }}</td></tr>
            </tbody>
        </table>

        @if($purchase->notes)
            <div class="notes"><span class="field-label">Notes</span>{{ $purchase->notes }}</div>
        @endif

        <footer><span>{{ $companyFooter ?: 'Computer generated purchase record' }}</span><span>{{ $companyName }}</span></footer>
    </main>

    @if($autoprint)
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 150));</script>
    @endif
</body>
</html>
