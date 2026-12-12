@extends('documents.layout',['title'=>$type.' · '.$party->name])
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
    <div style="text-align:right"><h1>{{ $type }}</h1><strong>{{ $party->name }}</strong><div class="muted">{{ $party->code ?: '' }}@if($party->code && $party->phone) · @endif{{ $party->phone ?: '' }}</div><div class="muted">{{ request('from','All dates') }} through {{ request('to','Present') }}</div></div>
</header>
<table><thead><tr><th>Date</th><th>Reference</th><th>Description</th><th class="num">Charges</th><th class="num">Payments</th><th class="num">Balance</th></tr></thead><tbody>@php($balance=(string)$opening)<tr><td>—</td><td>Opening</td><td>Opening balance</td><td class="num">—</td><td class="num">—</td><td class="num">{{$currencyCode}} {{number_format($balance,2)}}</td></tr>@foreach($entries as $entry)@php($balance=bcadd($balance,bcsub((string)$entry->debit,(string)$entry->credit,2),2))<tr><td>{{\Carbon\Carbon::parse($entry->date)->format('d M Y')}}</td><td>{{$entry->reference?:'—'}}</td><td>{{$entry->description}}</td><td class="num">{{(float)$entry->debit? $currencyCode.' '.number_format($entry->debit,2):'—'}}</td><td class="num">{{(float)$entry->credit? $currencyCode.' '.number_format($entry->credit,2):'—'}}</td><td class="num">{{$currencyCode}} {{number_format($balance,2)}}</td></tr>@endforeach</tbody></table>
@if(!empty($installmentSchedule) && $installmentSchedule->isNotEmpty())
<h2 style="font-size:15px;margin-top:24px">Installment schedules</h2><table><thead><tr><th>Order</th><th>Payment</th><th>Due date</th><th class="num">Amount</th><th class="num">Paid</th><th class="num">Remaining</th></tr></thead><tbody>@foreach($installmentSchedule as $row)<tr><td>{{ $row->order_number }}</td><td>{{ $row->type === 'down_payment' ? 'Down payment' : 'Installment '.$row->number }}</td><td>{{ \Carbon\Carbon::parse($row->due_date)->format('d M Y') }}</td><td class="num">{{$currencyCode}} {{ number_format((float)$row->amount,2) }}</td><td class="num">{{$currencyCode}} {{ number_format((float)$row->paid,2) }}</td><td class="num">{{$currencyCode}} {{ number_format((float)$row->remaining,2) }}</td></tr>@endforeach</tbody></table>
@endif
<div class="total"><div><div class="grand"><span>Closing balance</span><span>{{$currencyCode}} {{number_format($balance,2)}}</span></div></div></div>
<footer><span>{{ $companyFooter ?: 'Computer generated statement' }}</span><span>{{ $companyName }}</span></footer>
@endsection
