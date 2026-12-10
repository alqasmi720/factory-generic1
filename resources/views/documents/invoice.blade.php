@extends('documents.layout', ['title' => 'Invoice ' . $order->number])

@section('content')
@php
    $factoryAddress = $factoryAddress ?: 'Amin Colony Chowk, Kohat Road Peshawar.';
    $brandInitials = collect(preg_split('/\s+/', trim($companyName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_substr($part, 0, 1))
        ->implode('') ?: 'CO';
    $phones = $factoryPhone
        ? preg_split('/[\s,\/|]+/', trim($factoryPhone), -1, PREG_SPLIT_NO_EMPTY)
        : ['0321-9022723', '0314-9012177'];

    $balanceDue = max(0, (float) $order->total - (float) $paid);
    $customerDisplay = trim($order->customer . (!empty($order->business_name) ? ' (' . $order->business_name . ')' : ''));

    // Payment section helpers
    $ordinal = fn ($n) => $n . (in_array($n % 100, [11, 12, 13]) ? 'th' : match ($n % 10) { 1 => 'st', 2 => 'nd', 3 => 'rd', default => 'th' });
    $payList = collect($payments)->values();
    $payCount = $payList->count();
    $shownPayments = $payList->slice(-3)->values();
    $firstShownNo = $payCount - $shownPayments->count() + 1;

    $phonePath = 'M6.62 10.79a15.05 15.05 0 006.59 6.59l2.2-2.2a1 1 0 011.01-.24c1.12.37 2.33.57 3.58.57a1 1 0 011 1V20a1 1 0 01-1 1C10.07 21 3 13.93 3 5a1 1 0 011-1h3.5a1 1 0 011 1c0 1.25.2 2.46.57 3.58a1 1 0 01-.24 1.01l-2.21 2.2z';
    $phoneImg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="#2e8b3e"/><g transform="translate(5 5) scale(0.58)"><path fill="#ffffff" d="' . $phonePath . '"/></g></svg>');
    $pinImg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="#2e8b3e" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 110-5 2.5 2.5 0 010 5z"/></svg>');
    $ridgeImg = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="420" height="36" viewBox="0 0 105 9" preserveAspectRatio="none"><path fill="#26282b" d="M0 4.6 L5 2.6 L9 4 L15 1.2 L20 3.6 L26 2 L31 4 L38 1.5 L44 3.8 L50 2.4 L56 4.4 L58 5.6 L0 5.6 Z"/><path fill="#2e8b3e" d="M57 5.6 L60 2.4 L66 3.6 L72 1.4 L79 3.2 L86 1.8 L93 3.4 L99 1.6 L105 2.8 L105 9 L62 9 Z"/></svg>');
@endphp

<style>
    @font-face {
        font-family: 'Noto Nastaliq Urdu';
        font-style: normal;
        font-weight: 400;
        src: url('{{ parse_url(asset('fonts/noto-nastaliq-urdu-400.woff2'), PHP_URL_PATH) }}') format('woff2');
    }
    @font-face {
        font-family: 'Noto Naskh Arabic';
        font-style: normal;
        font-weight: 400;
        src: url('{{ parse_url(asset('fonts/noto-naskh-arabic-400.woff2'), PHP_URL_PATH) }}') format('woff2');
    }
    .abs { position: absolute; }
    .dot-v { position: absolute; top: 0; bottom: 0; width: 0; border-left: 1px solid #5b5f63; }

    .fp-monogram { font-size: 38px; font-weight: bold; letter-spacing: -2px; line-height: 38px; }
    .fp-brand-main { font-size: 19px; font-weight: bold; line-height: 19px; color: #26282b; }
    .fp-brand-sub { font-family: 'Times-Roman', 'Times New Roman', serif; font-style: italic; font-weight: bold; font-size: 15px; line-height: 15px; color: #2e8b3e; }
    .fp-tagline { font-size: 6.2px; font-weight: bold; line-height: 8px; }

    .fp-line-table { width: 100%; border-collapse: collapse; }
    .fp-line-table td { padding: 0; vertical-align: bottom; font-size: 8px; font-weight: bold; }
    .fp-line-table td.fill { border-bottom: 1px solid #2b2d30; font-size: 8.4px; padding: 0 1.5mm 0.4mm; }

    table.fp-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    table.fp-table th { height: 6mm; padding: 0 1.5mm; font-size: 8px; font-weight: bold; text-align: center; vertical-align: middle; }
    table.fp-table td { height: 5.8mm; padding: 1.2mm 1.6mm; font-size: 8px; vertical-align: top; line-height: 10px; }
    .c-qty { width: 15%; text-align: center; }
    .c-part { width: 51%; text-align: left; }
    .c-rate { width: 16%; text-align: center; }
    .c-amt { width: 18%; text-align: right; }
    .fp-item-name { font-weight: bold; }
    .fp-item-meta { font-size: 6.5px; color: #55595e; line-height: 8px; }
    .fp-item-detail { font-size: 6.5px; color: #2b2d30; line-height: 8px; }
    .fp-urdu { font-family: 'Noto Nastaliq Urdu', 'Noto Naskh Arabic', Tahoma, 'Segoe UI', Arial, sans-serif; font-weight: normal; font-size: 7.5px; }

    .fp-label { font-size: 8px; font-weight: bold; text-align: right; width: 16mm; }
    .fp-box { border: 1px solid #5b5f63; border-radius: 1.6mm; height: 5mm; width: 23mm; padding: 0 2mm; text-align: right; font-size: 8.6px; font-weight: bold; line-height: 4mm; }

    /* Payments */
    .fp-pay-title { font-size: 7.5px; font-weight: bold; line-height: 9px; border-bottom: 1px solid #5b5f63; margin-bottom: 0.8mm; }
    .fp-pay-row { font-size: 7.5px; line-height: 9px; white-space: nowrap; }
    .fp-pay-empty { font-size: 7.5px; color: #55595e; }
    .fp-totals { border-collapse: collapse; table-layout: fixed; width: 46mm; }
    .fp-totals td { padding: 0 0 0.8mm 0; vertical-align: middle; }
    .fp-totals td.fp-label { padding-right: 1.5mm; }

    .fp-phone { font-size: 8px; font-weight: bold; }
    .fp-phone img { width: 11px; height: 11px; vertical-align: middle; margin-right: 4px; }
    .fp-line { position: absolute; border-top: 1px solid #2e8b3e; height: 0; top: 128.4mm; }
    .fp-seg { position: absolute; top: 127.7mm; width: 2.6mm; height: 1.4mm; background: #26282b; transform: skewX(-25deg); }
    .fp-address { text-align: center; font-size: 8px; font-weight: bold; }
    .fp-address img { width: 11px; height: 11px; vertical-align: middle; margin-right: 3px; }
</style>

{{-- Ridge --}}
<img class="abs" src="{{ $ridgeImg }}" style="left:0; top:0; width:105mm; height:9mm;">

{{-- Brand --}}
<div class="abs fp-monogram" style="left:5mm; top:4.6mm;"><span style="color:#2e8b3e;">{{ mb_substr($brandInitials, 0, 1) }}</span><span style="color:#26282b;">{{ mb_substr($brandInitials, 1, 1) }}</span></div>
<div class="abs fp-brand-main" style="left:20mm; top:10mm; width:38mm; max-height:7mm; overflow:hidden; font-size:15px;">{{ $companyName }}</div>


{{-- Tagline + Sr.No. --}}
<div class="abs" style="left:60mm; top:10.5mm; width:40mm;">
    <div class="fp-tagline">DEAL IN CORRUGATED<br>CARTONS &amp; SHEETS</div>
</div>
<div class="abs" style="left:60mm; top:18mm; width:40mm;">
    <table class="fp-line-table"><tr>
        <td style="width:10mm;">Sr.No.</td>
        <td class="fill" style="text-align:center; font-size:9.5px;">{{ $order->number }}</td>
    </tr></table>
</div>

{{-- Name / Date --}}
<div class="abs" style="left:5mm; top:25.5mm; width:95mm;">
    <table class="fp-line-table"><tr>
        <td style="width:9mm;">Name</td>
        <td class="fill">{{ $customerDisplay }}</td>
        <td style="width:2mm;"></td>
        <td style="width:8mm;">Date</td>
        <td class="fill" style="width:22mm; text-align:center;">{{ \Carbon\Carbon::parse($order->ordered_at)->format('d/m/y') }}</td>
    </tr></table>
</div>

{{-- Table (fixed height; dotted dividers drawn separately so they reach the bottom) --}}
<div class="abs" style="left:5mm; top:32mm; width:95mm; height:64mm; border:1px solid #5b5f63; border-radius:3mm; overflow:hidden;">
    <div class="dot-v" style="left:15%;"></div>
    <div class="dot-v" style="left:66%;"></div>
    <div class="dot-v" style="left:82%;"></div>
    <div class="abs" style="left:0; right:0; top:6mm; border-top:1px solid #5b5f63; height:0;"></div>

    <table class="fp-table abs" style="left:0; top:0;">
        <thead>
            <tr>
                <th class="c-qty">Qty</th>
                <th class="c-part">Particulars</th>
                <th class="c-rate">Rate</th>
                <th class="c-amt">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
                @php
                    $specDetails = collect([
                        $item->product_name ? $item->product_type : null,
                        $item->paper_type,
                        $item->paper_grade,
                        $item->notes,
                    ])->filter()->implode(' · ');
                @endphp
                <tr>
                    <td class="c-qty">{{ $item->quantity }}</td>
                    <td class="c-part">
                        <span class="fp-item-name">{{ $item->product_name ?: $item->product_type }}</span>
                        @if($specDetails !== '')
                            <div class="fp-item-meta">{{ $specDetails }}</div>
                        @endif
                        @if($item->length || $item->width || $item->height)
                            <div class="fp-item-detail">Dimensions: Length {{ $item->length ?? '—' }}, Width {{ $item->width ?? '—' }}, Height {{ $item->height ?? '—' }} {{ $item->unit }}</div>
                        @endif
                        <div class="fp-item-detail">Nali (<span class="fp-urdu">نالی</span>): {{ $item->nali !== null ? rtrim(rtrim(number_format((float) $item->nali, 2, '.', ''), '0'), '.') : '—' }} &nbsp; Kat (<span class="fp-urdu">کاٹ</span>): {{ $item->kat !== null ? rtrim(rtrim(number_format((float) $item->kat, 2, '.', ''), '0'), '.') : '—' }}</div>
                    </td>
                    <td class="c-rate">{{ number_format($item->unit_price, 0) }}</td>
                    <td class="c-amt">{{ number_format($item->line_total, 0) }}</td>
                </tr>
            @endforeach
            @if(!empty($order->notes))
                <tr>
                    <td class="c-qty"></td>
                    <td class="c-part"><div class="fp-item-meta">Note: {{ $order->notes }}</div></td>
                    <td class="c-rate"></td>
                    <td class="c-amt"></td>
                </tr>
            @endif
        </tbody>
    </table>
</div>

{{-- Payments (left) --}}
<div class="abs" style="left:5mm; top:98mm; width:47mm; height:13mm; overflow:hidden;">
    <div class="fp-pay-title">Payments{{ $payCount > 3 ? ' (' . $payCount . ', last 3 shown)' : '' }}</div>
    @forelse($shownPayments as $i => $payment)
        <div class="fp-pay-row">
            {{ $ordinal($firstShownNo + $i) }} · {{ \Carbon\Carbon::parse($payment->paid_at)->format('d/m/y') }}: {{ number_format($payment->allocated_amount, 0) }}
        </div>
    @empty
        <div class="fp-pay-empty">No payments recorded</div>
    @endforelse
</div>

{{-- Totals (right) --}}
<div class="abs" style="left:54mm; top:98mm; width:46mm;">
    <table class="fp-totals">
        <tr>
            <td class="fp-label">Total</td>
            <td><div class="fp-box">{{ number_format($order->total, 0) }}</div></td>
        </tr>
        <tr>
            <td class="fp-label">Paid</td>
            <td><div class="fp-box">{{ number_format($paid, 0) }}</div></td>
        </tr>
        <tr>
            <td class="fp-label">Remaining</td>
            <td><div class="fp-box">{{ number_format($balanceDue, 0) }}</div></td>
        </tr>
    </table>
</div>

{{-- Signature --}}
<div class="abs" style="left:5mm; top:112.6mm; width:45mm; font-size:8px; font-weight:bold;">
    Signature:
    <span style="display:inline-block; width:24mm; border-bottom:1px solid #5b5f63;">&nbsp;</span>
</div>

{{-- Phones --}}
@foreach(array_slice($phones, 0, 2) as $i => $phone)
    <div class="abs fp-phone" style="left:5mm; top:{{ 117.5 + $i * 4.6 }}mm;">
        <img src="{{ $phoneImg }}"> {{ $phone }}
    </div>
@endforeach

{{-- Divider: green line, black slanted blocks, green line --}}
<div class="fp-line" style="left:5mm; width:33.5mm;"></div>
@for($i = 0; $i < 8; $i++)
    <div class="fp-seg" style="left:{{ 39.6 + $i * 3.2 }}mm;"></div>
@endfor
<div class="fp-line" style="left:66.5mm; width:33.5mm;"></div>

{{-- Address --}}
<div class="abs fp-address" style="left:5mm; top:132mm; width:95mm;">
    <img src="{{ $pinImg }}"> {{ $factoryAddress }}
</div>
@if(!empty($autoprint))
    <script>
        window.addEventListener('load', () => document.fonts.ready.then(() => window.print()));
    </script>
@endif
@endsection
