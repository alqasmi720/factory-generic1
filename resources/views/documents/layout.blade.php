<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} · {{ $companyName }}</title>
    <link href="{{ parse_url(asset('css/fonts.css'), PHP_URL_PATH) }}" rel="stylesheet">
    <style>
        @page { size: A4; margin: 16mm; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #eef1f5; }
        body { font-family: "Noto Nastaliq Urdu", "Noto Naskh Arabic", Tahoma, "Segoe UI", Arial, sans-serif; font-size: 12px; line-height: 1.5; color: #202733; }
        .sheet { max-width: 210mm; min-height: 260mm; margin: 0 auto 24px; padding: 16mm; background: #ffffff; box-shadow: 0 5px 24px #17203320; }
        .document-print-toolbar { max-width: 210mm; margin: 14px auto; text-align: center; color: #5b6472; font: 14px Arial, sans-serif; }
        .document-print-toolbar button { margin-right: 10px; border: 0; border-radius: 6px; padding: 10px 16px; background: #245c47; color: #fff; font-weight: 700; cursor: pointer; }
        .top, .header { display: flex; justify-content: space-between; gap: 20px; padding: 0 0 20px; border-bottom: 3px solid #245c47; }
        .brand, .company { font-size: 22px; font-weight: 700; color: #173b30; }
        .tagline { color: #657080; font-size: 11px; }
        .muted { color: #6b7280; }
        h1, h2, h3 { color: #202733; }
        h1 { margin: 0 0 5px; font-size: 23px; letter-spacing: .02em; }
        .summary, .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin: 20px 0; }
        .summary-card, .meta > div { padding: 13px 15px; border: 1px solid #dfe4e8; border-radius: 8px; }
        .summary-card .label, .meta .muted { display: block; color: #657080; font-size: 11px; text-transform: uppercase; letter-spacing: .07em; }
        .summary-card .value, .meta strong { display: block; margin-top: 4px; font-size: 18px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .details { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; padding: 18px 0 22px; }
        .field-label { display: block; margin-bottom: 3px; color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 9px 10px; border-bottom: 1px solid #e1e5e9; text-align: left; }
        th { background: #f0f2f4; color: #3e4856; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .total { display: flex; justify-content: flex-end; margin-top: 18px; }
        .total > div { min-width: 280px; }
        .total > div, .grand { display: flex; justify-content: space-between; gap: 30px; padding: 5px 0; }
        .grand { border-top: 2px solid #303a46; margin-top: 4px; padding-top: 10px; font-size: 16px; font-weight: 700; }
        .notes { margin-top: 20px; padding: 12px 14px; border: 1px solid #e1e5e9; border-radius: 7px; white-space: pre-wrap; }
        footer, .document-footer { margin-top: 30px; padding-top: 10px; border-top: 1px solid #dfe4e8; color: #7a8390; font-size: 11px; display: flex; justify-content: space-between; }
        @media print {
            html, body { background: #fff; }
            .sheet { max-width: none; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            .document-print-toolbar { display: none !important; }
            thead { display: table-header-group; }
            tr, .summary-card, .summary, .meta, .details { break-inside: avoid; page-break-inside: avoid; }
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    </style>
</head>
<body>
    @if(!empty($autoprint))
        <div class="document-print-toolbar">
            <button type="button" onclick="window.print()">Print / Save as PDF</button>
            <span>Choose “Save as PDF” as the printer.</span>
        </div>
    @endif
    <div class="sheet">
        @yield('content')
    </div>
</body>
</html>
