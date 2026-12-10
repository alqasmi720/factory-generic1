@extends('documents.layout', ['title' => 'Invoice ' . $order->number])

@section('content')
<style>
    @page { size: A4; margin: 14mm; }
    .sheet { width: auto; height: auto; min-height: 270mm; padding: 14mm; overflow: visible; }
    .invoice-head { display:flex; justify-content:space-between; gap:20px; border-bottom:2px solid #334155; padding-bottom:14px; }
    h1 { margin:0 0 6px; font-size:24px; } .muted { color:#64748b; }
    table { width:100%; border-collapse:collapse; margin-top:24px; } th,td { padding:9px 7px; border-bottom:1px solid #e2e8f0; text-align:left; }
    th { background:#f1f5f9; } .num { text-align:right; white-space:nowrap; }
    .summary { margin:22px 0 0 auto; width:280px; } .summary div { display:flex; justify-content:space-between; padding:5px 0; }
    .custom { font-size:11px; color:#64748b; display:block; margin-top:3px; }
    @media print { .sheet { padding:0; min-height:auto; } }
</style>
<header class="invoice-head">
    <div>@if($companyLogoUrl)<img src="{{ $companyLogoUrl }}" alt="" style="max-height:70px;max-width:180px;object-fit:contain;margin-bottom:8px"><br>@endif<h1>{{ $companyName }}</h1>@if($factoryAddress)<div>{{ $factoryAddress }}</div>@endif @if($factoryPhone)<div>{{ $factoryPhone }}</div>@endif</div>
    <div style="text-align:right"><h1>Invoice</h1><strong>{{ $order->number }}</strong><div>{{ \Carbon\Carbon::parse($order->ordered_at)->format('d M Y') }}</div></div>
</header>
<p><strong>Bill to:</strong> {{ $order->customer }}@if($order->business_name) · {{ $order->business_name }}@endif<br>{{ $order->phone }}<br>{{ $order->address }}</p>
@php($orderValues = json_decode($order->custom_fields ?: '[]', true) ?: [])
@foreach($orderFields as $field)@if($field->show_on_invoice && isset($orderValues[$field->key]) && $orderValues[$field->key] !== '')<div><strong>{{ $field->label }}:</strong> {{ is_array($orderValues[$field->key]) ? implode(', ', $orderValues[$field->key]) : $orderValues[$field->key] }}</div>@endif @endforeach
<table><thead><tr><th>Item</th><th class="num">Quantity</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead><tbody>
@foreach($items as $item)
    @php($values = json_decode($item->custom_fields ?: '[]', true) ?: [])
    <tr><td><strong>{{ $item->description }}</strong>@foreach($itemFields as $field)@if($field->show_on_invoice && isset($values[$field->key]) && $values[$field->key] !== '')<span class="custom">{{ $field->label }}: {{ is_array($values[$field->key]) ? implode(', ', $values[$field->key]) : $values[$field->key] }}</span>@endif @endforeach</td><td class="num">{{ number_format($item->quantity) }}</td><td class="num">{{ number_format((float)$item->unit_price,2) }}</td><td class="num">{{ number_format((float)$item->line_total,2) }}</td></tr>
@endforeach
</tbody></table>
<div class="summary"><div><span>Total</span><strong>{{ $currencyCode }} {{ number_format((float)$order->total,2) }}</strong></div><div><span>Paid</span><strong>{{ $currencyCode }} {{ number_format((float)$paid,2) }}</strong></div><div><span>Balance due</span><strong>{{ $currencyCode }} {{ number_format(max(0,(float)$order->total-(float)$paid),2) }}</strong></div></div>
@if(!empty($installmentSchedule))
<h3>Installment schedule</h3>
<table><thead><tr><th>Payment</th><th>Due date</th><th class="num">Amount</th><th class="num">Paid</th><th class="num">Remaining</th></tr></thead><tbody>
@foreach($installmentSchedule as $row)<tr><td>{{ $row['type'] === 'down_payment' ? 'Down payment' : 'Installment '.$row['number'] }}</td><td>{{ \Carbon\Carbon::parse($row['due_date'])->format('d M Y') }}</td><td class="num">{{ $currencyCode }} {{ number_format((float)$row['amount'],2) }}</td><td class="num">{{ $currencyCode }} {{ number_format((float)$row['paid'],2) }}</td><td class="num">{{ $currencyCode }} {{ number_format((float)$row['remaining'],2) }}</td></tr>@endforeach
</tbody></table>
@php($next = collect($installmentSchedule)->where('remaining','!=','0.00')->sortBy('due_date')->first())
@if($next)<p><strong>Next due:</strong> {{ \Carbon\Carbon::parse($next['due_date'])->format('d M Y') }} · {{ $currencyCode }} {{ number_format((float)$next['remaining'],2) }}</p>@endif
@endif
@if($payments->isNotEmpty())<h3>Payments</h3><table><thead><tr><th>Date</th><th>Reference</th><th class="num">Amount</th></tr></thead><tbody>@foreach($payments as $payment)<tr><td>{{ \Carbon\Carbon::parse($payment->paid_at)->format('d M Y') }}</td><td>{{ $payment->number ?: $payment->reference ?: $payment->method }}</td><td class="num">{{ number_format((float)$payment->allocated_amount,2) }}</td></tr>@endforeach</tbody></table>@endif
@if($companyFooter)<p style="margin-top:24px;text-align:center;color:#64748b">{{ $companyFooter }}</p>@endif
@if(!empty($autoprint))<script>window.addEventListener('load',()=>window.print())</script>@endif
@endsection
