@extends('documents.layout', ['title' => 'Invoice ' . $order->number])

@section('content')
<header class="header">
    <div>
        @if($companyLogoUrl)<img src="{{ $companyLogoUrl }}" alt="" style="max-height:60px;max-width:160px;object-fit:contain;display:block;margin-bottom:8px">@endif
        <div class="company">{{ $companyName }}</div>
        @if($companyTagline)<div class="tagline">{{ $companyTagline }}</div>@endif
        @if($factoryAddress)<div class="muted">{{ $factoryAddress }}</div>@elseif($companyAddress)<div class="muted">{{ $companyAddress }}</div>@endif
        @if($factoryPhone)<div class="muted">{{ $factoryPhone }}</div>@elseif($companyPhone)<div class="muted">{{ $companyPhone }}</div>@endif
        @if($companyEmail)<div class="muted">{{ $companyEmail }}</div>@endif
    </div>
    <div style="text-align:right">
        <h1>Invoice</h1>
        <strong>{{ $order->number }}</strong>
        <div class="muted">{{ \Carbon\Carbon::parse($order->ordered_at)->format('d M Y') }}</div>
        <div class="muted">Printed {{ now()->format('d M Y, h:i A') }}</div>
    </div>
</header>
<section class="details">
    <div>
        <span class="field-label">Bill to</span>
        <strong>{{ $order->customer }}</strong>
        @if($order->business_name)<div class="muted">{{ $order->business_name }}</div>@endif
        @if($order->phone)<div class="muted">{{ $order->phone }}</div>@endif
        @if($order->address)<div class="muted">{{ $order->address }}</div>@endif
    </div>
    <div>
        <span class="field-label">Invoice details</span>
        <strong>{{ $order->number }}</strong>
        <div class="muted">{{ \Carbon\Carbon::parse($order->ordered_at)->format('d M Y') }}</div>
    </div>
</section>
@php($orderValues = json_decode($order->custom_fields ?: '[]', true) ?: [])
@foreach($orderFields as $field)@if($field->show_on_invoice && isset($orderValues[$field->key]) && $orderValues[$field->key] !== '')<div><strong>{{ $field->label }}:</strong> {{ is_array($orderValues[$field->key]) ? implode(', ', $orderValues[$field->key]) : $orderValues[$field->key] }}</div>@endif @endforeach
<table><thead><tr><th>Item</th><th class="num">Quantity</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead><tbody>
@foreach($items as $item)
    @php($values = json_decode($item->custom_fields ?: '[]', true) ?: [])
    <tr><td><strong>{{ $item->description }}</strong>@foreach($itemFields as $field)@if($field->show_on_invoice && isset($values[$field->key]) && $values[$field->key] !== '')<span class="tagline" style="display:block">{{ $field->label }}: {{ is_array($values[$field->key]) ? implode(', ', $values[$field->key]) : $values[$field->key] }}</span>@endif @endforeach</td><td class="num">{{ number_format($item->quantity) }}</td><td class="num">{{ $currencyCode }} {{ number_format((float)$item->unit_price,2) }}</td><td class="num">{{ $currencyCode }} {{ number_format((float)$item->line_total,2) }}</td></tr>
@endforeach
</tbody></table>
<div class="total"><div>
    <div><span>Subtotal / Total</span><strong>{{ $currencyCode }} {{ number_format((float)$order->total,2) }}</strong></div>
    <div><span>Paid</span><strong>{{ $currencyCode }} {{ number_format((float)$paid,2) }}</strong></div>
    <div class="grand"><span>Balance due</span><strong>{{ $currencyCode }} {{ number_format(max(0,(float)$order->total-(float)$paid),2) }}</strong></div>
</div></div>
@if(!empty($installmentSchedule))
<h3>Installment schedule</h3>
<table><thead><tr><th>Payment</th><th>Due date</th><th class="num">Amount</th><th class="num">Paid</th><th class="num">Remaining</th></tr></thead><tbody>
@foreach($installmentSchedule as $row)<tr><td>{{ $row['type'] === 'down_payment' ? 'Down payment' : 'Installment '.$row['number'] }}</td><td>{{ \Carbon\Carbon::parse($row['due_date'])->format('d M Y') }}</td><td class="num">{{ $currencyCode }} {{ number_format((float)$row['amount'],2) }}</td><td class="num">{{ $currencyCode }} {{ number_format((float)$row['paid'],2) }}</td><td class="num">{{ $currencyCode }} {{ number_format((float)$row['remaining'],2) }}</td></tr>@endforeach
</tbody></table>
@php($next = collect($installmentSchedule)->where('remaining','!=','0.00')->sortBy('due_date')->first())
@if($next)<p><strong>Next due:</strong> {{ \Carbon\Carbon::parse($next['due_date'])->format('d M Y') }} · {{ $currencyCode }} {{ number_format((float)$next['remaining'],2) }}</p>@endif
@endif
@if($payments->isNotEmpty())<h3>Payments</h3><table><thead><tr><th>Date</th><th>Reference</th><th class="num">Amount</th></tr></thead><tbody>@foreach($payments as $payment)<tr><td>{{ \Carbon\Carbon::parse($payment->paid_at)->format('d M Y') }}</td><td>{{ $payment->number ?: $payment->reference ?: $payment->method }}</td><td class="num">{{ $currencyCode }} {{ number_format((float)$payment->allocated_amount,2) }}</td></tr>@endforeach</tbody></table>@endif
<footer><span>{{ $companyFooter ?: 'Computer generated invoice' }}</span><span>{{ $companyName }}</span></footer>
@if(!empty($autoprint))<script>window.addEventListener('load',()=>window.print())</script>@endif
@endsection
