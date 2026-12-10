<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link href="{{ parse_url(asset('css/fonts.css'), PHP_URL_PATH) }}" rel="stylesheet">
    <style>
        @page { size: 105mm 148mm; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #ffffff; }
        body { font-family: "Noto Nastaliq Urdu", "Noto Naskh Arabic", Tahoma, "Segoe UI", Arial, sans-serif; font-size: 9.5px; color: #2b2d30; }
        /* Keep the printed invoice just under A5 height to avoid a blank extra page. */
        .sheet { position: relative; width: 105mm; height: 147mm; overflow: hidden; background: #ffffff; }
        .document-print-toolbar { padding: 10px 14px; text-align: center; font: 14px Arial, sans-serif; }
        .document-print-toolbar button { margin-right: 10px; padding: 8px 12px; cursor: pointer; }
        @media print { .document-print-toolbar { display: none !important; } }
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
