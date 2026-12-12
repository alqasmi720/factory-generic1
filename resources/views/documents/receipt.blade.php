@extends('documents.layout',['title'=>'Receipt '.$payment->number])
@section('content')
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
        <h1>Receipt</h1>
        <strong>{{ $payment->number }}</strong>
        <div class="muted">{{ \Carbon\Carbon::parse($payment->paid_at)->format('d M Y, h:i A') }}</div>
    </div>
</header>
<section class="meta">
    <div><span class="muted">Received from / Paid to</span><strong>{{ $payment->party }}</strong><span>{{ $payment->party_code ?: '' }}@if($payment->party_code && $payment->phone) · @endif{{ $payment->phone ?: '' }}</span></div>
    <div><span class="muted">Amount</span><strong>{{ $currencyCode }} {{ number_format($payment->amount,2) }}</strong></div>
    <div><span class="muted">Method / reference</span><strong>{{ $payment->method }}</strong><span>{{ $payment->reference ?: '—' }}</span></div>
</section>
<h2 style="font-size:15px">Allocations</h2>
<table><thead><tr><th>Document</th><th class="num">Allocated</th></tr></thead><tbody>
@forelse($allocations as $allocation)<tr><td>{{ $allocation->reference }}</td><td class="num">{{ $currencyCode }} {{ number_format($allocation->amount,2) }}</td></tr>
@empty<tr><td colspan="2" class="muted">Unallocated advance</td></tr>@endforelse
</tbody></table>
<div class="total"><div><div class="grand"><span>Unallocated amount</span><span>{{ $currencyCode }} {{ number_format(max(0,$payment->amount-$allocations->sum('amount')),2) }}</span></div></div></div>
<div class="notes"><span class="field-label">Notes</span>{{ $payment->notes ?: '—' }}</div>
<footer><span>{{ $companyFooter ?: 'Computer generated receipt' }}</span><span>{{ $companyName }}</span></footer>
@endsection
