<div class="heading">
    <div>
        <h1>{{$record->number}}</h1>
        <p><a class="party-link" href="/?page_name=customer&id={{$record->customer_id}}">{{$record->customer}}</a> · Placed {{\Carbon\Carbon::parse($record->ordered_at)->format('d M Y, h:i A')}}</p>
    </div>
    <div class="quick">
        <span class="status {{Str::slug($record->status)}}">{{$record->status}}</span>
        @if(auth()->user()->role!=="Operational Staff" && $record->status==="Pending")
            <a class="btn btn-outline-primary" href="/?page_name=edit-order&id={{$record->id}}"><i class="bi bi-pencil"></i>Edit order</a>
        @endif
        @if(auth()->user()->role!=="Operational Staff")
            <a class="btn btn-outline-primary" target="_blank" href="{{ route('documents.invoice-pdf', $record->id) }}"><i class="bi bi-file-earmark-pdf"></i> Download PDF / Print</a>
            <span class="small text-secondary">Choose “Save as PDF” as the printer.</span>
        @endif
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i>Print invoice</button>
    </div>
</div>

@if(auth()->user()->role!=="Operational Staff")
@php($orderBalance = bccomp((string)$record->total, (string)$paid, 2) > 0 ? bcsub((string)$record->total, (string)$paid, 2) : '0.00')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-soft.kpi label="Order total" value="PKR {{number_format($record->total,2)}}" icon="bi-receipt" gradient="info" />
    </div>
    <div class="col-md-4">
        <x-soft.kpi label="Total paid" value="PKR {{number_format($paid,2)}}" icon="bi-check2-circle" gradient="emerald" />
    </div>
    <div class="col-md-4">
        <x-soft.kpi label="Outstanding" value="PKR {{number_format((float)$orderBalance,2)}}" icon="bi-wallet2" gradient="amber" />
    </div>
</div>
@endif

<div class="row g-4 align-items-start">
    @if(!empty($installmentSchedule))
    <div class="col-12"><div class="card"><div class="card-head"><div><h2 class="section-title">Installment schedule</h2><p class="section-sub">Total payable: PKR {{ number_format((float) $installmentTerms->total_payable, 2) }}</p></div></div><div class="table-wrap"><table class="table"><thead><tr><th>Payment</th><th>Due date</th><th>Amount</th><th>Paid</th><th>Remaining</th><th>Status</th></tr></thead><tbody>
        @foreach($installmentSchedule as $entry)<tr><td>{{ $entry['type'] === 'down_payment' ? 'Down payment' : 'Installment '.$entry['number'] }}</td><td>{{ \Carbon\Carbon::parse($entry['due_date'])->format('d M Y') }}</td><td>PKR {{ number_format((float) $entry['amount'], 2) }}</td><td>PKR {{ number_format((float) $entry['paid'], 2) }}</td><td>PKR {{ number_format((float) $entry['remaining'], 2) }}</td><td>{{ ucfirst($entry['status']) }}</td></tr>@endforeach
    </tbody></table></div></div></div>
    @endif
    <div class="col-xl-8 d-flex flex-column gap-4">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Order items</h2>
                    <p class="section-sub">Product details and approved pricing</p>
                </div>
                @if(auth()->user()->role!=="Operational Staff")
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#paymentModal"><i class="bi bi-plus-lg"></i>Record Payment</button>
                @endif
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product / Grade</th>
                            <th>Dimensions</th>
                            <th>Nali / Kat</th>
                            <th>Qty</th>
                            @if(auth()->user()->role!=="Operational Staff")
                                <th>Unit price</th>
                                <th>Line total</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td>
                                    @if($item->product_code)<span class="pill me-1">{{$item->product_code}}</span>@endif
                                    <strong>{{$item->product_name ?: $item->product_type}}</strong>
                                    <small class="d-block text-secondary">{{collect([$item->product_name ? $item->product_type : null, $item->paper_type, $item->paper_grade])->filter()->implode(' · ')}}</small>
                                    @if($item->notes)<small class="d-block text-muted">{{$item->notes}}</small>@endif
                                </td>
                                <td>{{$item->length?:'—'}} × {{$item->width?:'—'}} × {{$item->height?:'—'}} {{$item->unit}}</td>
                                <td>{{ $item->nali !== null ? rtrim(rtrim(number_format((float)$item->nali, 6, '.', ''), '0'), '.') : '—' }} / {{ $item->kat !== null ? rtrim(rtrim(number_format((float)$item->kat, 6, '.', ''), '0'), '.') : '—' }}</td>
                                <td>{{number_format($item->quantity)}}</td>
                                @if(auth()->user()->role!=="Operational Staff")
                                    <td>PKR {{number_format($item->unit_price,2)}}</td>
                                    <td><strong>PKR {{number_format($item->line_total,2)}}</strong></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if(auth()->user()->role!=="Operational Staff")
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Payment history</h2>
                    <p class="section-sub">Financial lifecycle stays separate from delivery status.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date / time</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Notes</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $p)
                            <tr>
                                <td>{{\Carbon\Carbon::parse($p->paid_at)->format('d M Y · h:i A')}}</td>
                                <td>{{$p->method}}</td>
                                <td>{{$p->reference?:'—'}}</td>
                                <td class="text-secondary">{{$p->notes?:'—'}}</td>
                                <td class="text-end"><strong>PKR {{number_format($p->amount,2)}}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-soft.empty icon="bi-credit-card" title="No payments recorded" message="Payments allocated to this order will appear here." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <div class="col-xl-4">
        <div class="card p-4">
            <h2 class="section-title mb-4">Production and delivery</h2>
            <form method="post" action="/orders/{{$record->id}}" class="d-flex flex-column gap-3">@csrf
                <div>
                    <label class="form-label">Order status</label>
                    <select class="form-select" name="status">
                        @foreach(['Pending','In Production','Ready for Delivery','Delivered','Cancelled'] as $st)
                            <option @selected($record->status===$st)>{{$st}}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Delivery status</label>
                    <select class="form-select" name="delivery_status">
                        @foreach(['Pending','Scheduled','Delivered','Collected'] as $deliveryState)
                            <option @selected(($record->delivery_status?:'Pending')===$deliveryState)>{{$deliveryState}}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Delivery method</label>
                    <input class="form-control" name="delivery_method" value="{{$record->delivery_method}}" placeholder="Delivery or collection">
                </div>
                <div>
                    <label class="form-label">Dispatch / collection date</label>
                    <input class="form-control" type="datetime-local" name="dispatched_at" value="{{$record->dispatched_at?\Carbon\Carbon::parse($record->dispatched_at)->format('Y-m-d\TH:i'):''}}">
                </div>
                <div>
                    <label class="form-label">Delivery notes</label>
                    <textarea class="form-control" name="delivery_notes" rows="2">{{$record->delivery_notes}}</textarea>
                </div>
                <div class="pt-2">
                    <button class="btn btn-outline-primary w-100">Save status and delivery</button>
                </div>
            </form>
            <div class="border-top mt-4 pt-4 d-flex flex-column gap-3">
                <div>
                    <span class="detail-label">Expected date</span>
                    <div class="detail-value">{{$record->expected_at?\Carbon\Carbon::parse($record->expected_at)->format('d M Y'):'Not set'}}</div>
                </div>
                <div>
                    <span class="detail-label">Order notes</span>
                    <div class="detail-value fw-normal text-secondary" style="line-height: 1.55;">{{$record->notes?:'No notes'}}</div>
                </div>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->role!=="Operational Staff")
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="false" style="z-index: 2000;">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="/payments/customer">@csrf
                <input type="hidden" name="_payment_form" value="1">
                <input type="hidden" name="party_id" value="{{$record->customer_id}}">
                <input type="hidden" name="order_id" value="{{$record->id}}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Record customer payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if(old('_payment_form') && (int) old('order_id') === (int) $record->id && $errors->default->any())
                        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->default->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif
                    <div class="notice mb-3">Outstanding balance: <strong class="tabular-nums">PKR {{number_format(max(0,$record->total-$paid),2)}}</strong></div>
                    <div class="mb-3">
                        <label class="form-label">Amount (PKR)</label>
                        <input class="form-control" name="amount" type="number" step=".01" min=".01" max="{{max(0,$record->total-$paid)}}" value="{{ old('_payment_form') && (int) old('order_id') === (int) $record->id ? old('amount') : '' }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date and time</label>
                        <input class="form-control" type="datetime-local" name="paid_at" value="{{old('_payment_form') && (int) old('order_id') === (int) $record->id ? old('paid_at', now()->format('Y-m-d\TH:i')) : now()->format('Y-m-d\TH:i')}}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment method</label>
                        <select class="form-select" name="method">
                            <option @selected(old('_payment_form') && (int) old('order_id') === (int) $record->id && old('method') === 'Cash')>Cash</option>
                            <option @selected(old('_payment_form') && (int) old('order_id') === (int) $record->id && old('method') === 'Bank transfer')>Bank transfer</option>
                            <option @selected(old('_payment_form') && (int) old('order_id') === (int) $record->id && old('method') === 'Cheque')>Cheque</option>
                            <option @selected(old('_payment_form') && (int) old('order_id') === (int) $record->id && old('method') === 'Other')>Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reference</label>
                        <input class="form-control" name="reference" value="{{ old('_payment_form') && (int) old('order_id') === (int) $record->id ? old('reference') : '' }}">
                    </div>
                    <label class="form-label">Notes</label>
                    <textarea class="form-control" name="notes" rows="2">{{ old('_payment_form') && (int) old('order_id') === (int) $record->id ? old('notes') : '' }}</textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Save payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    const orderPaymentModal = document.getElementById('paymentModal');
    if (orderPaymentModal) document.body.appendChild(orderPaymentModal);
</script>
@if(old('_payment_form') && (int) old('order_id') === (int) $record->id && $errors->default->any())
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('paymentModal');
            if (modal && window.bootstrap) bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    </script>
@endif
@endif
