<div class="heading">
    <div>
        <h1>
            <small class="text-secondary">{{ $coreFields['number']->label ?? 'Order number' }}:</small>
            {{ $record->number }}
        </h1>
        <p>
            <a href="/?page_name=customer&id={{ $record->customer_id }}">{{ $record->customer }}</a>
            · {{ \Carbon\Carbon::parse($record->ordered_at)->format('d M Y') }}
        </p>
    </div>
    <div class="quick">
        <span class="status {{ Str::slug($record->status) }}">{{ $record->status }}</span>
        <a class="btn btn-outline-primary" target="_blank" href="{{ route('documents.invoice', $record->id) }}">Print invoice</a>
        @if(auth()->user()->role !== 'Operational Staff' && $record->status === 'Pending')
            <a class="btn btn-outline-secondary" href="/?page_name=edit-order&id={{ $record->id }}">Edit</a>
        @endif
    </div>
</div>

@php
    $balance = bccomp((string)$record->total, (string)$paid, 2) > 0
        ? bcsub((string)$record->total, (string)$paid, 2)
        : '0.00';
@endphp

@if(auth()->user()->role !== 'Operational Staff')
    <div class="row g-3 mb-4">
        <div class="col-md-4"><x-soft.kpi label="Order total" :value="number_format((float)$record->total,2)" icon="bi-receipt" gradient="info" /></div>
        <div class="col-md-4"><x-soft.kpi label="Received" :value="number_format((float)$paid,2)" icon="bi-check2-circle" gradient="emerald" /></div>
        <div class="col-md-4"><x-soft.kpi label="Still to receive" :value="number_format((float)$balance,2)" icon="bi-wallet2" gradient="amber" /></div>
    </div>
@endif

@if(!empty($installmentSchedule))
    <div class="card mb-4">
        <div class="card-head">
            <div>
                <h2 class="section-title">Installment schedule</h2>
                <p class="section-sub">Total payable: {{ number_format((float)$installmentTerms->total_payable,2) }}</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Payment</th><th>Due date</th><th>Amount</th><th>Paid</th><th>Remaining</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($installmentSchedule as $row)
                    <tr>
                        <td>{{ $row['type'] === 'down_payment' ? 'Down payment' : 'Installment '.$row['number'] }}</td>
                        <td>{{ \Carbon\Carbon::parse($row['due_date'])->format('d M Y') }}</td>
                        <td>{{ number_format((float)$row['amount'],2) }}</td>
                        <td>{{ number_format((float)$row['paid'],2) }}</td>
                        <td>{{ number_format((float)$row['remaining'],2) }}</td>
                        <td>{{ ucfirst($row['status']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if(auth()->user()->role !== 'Operational Staff' && bccomp((string)$paid,'0.00',2)===0)
            <div class="p-4 border-top">
                <details>
                    <summary class="btn btn-outline-secondary">Reschedule</summary>
                    <form method="post" action="{{ route('installments.reschedule',$record->id) }}" class="row g-2 mt-3">
                        @csrf
                        <input type="hidden" name="order_date" value="{{ \Carbon\Carbon::parse($record->ordered_at)->format('Y-m-d') }}">
                        <div class="col-md-4"><label class="form-label">Reason *</label><input class="form-control" name="reason" minlength="5" maxlength="1000" required></div>
                        <div class="col-md-3"><label class="form-label">Payments</label><input class="form-control" name="duration" type="number" min="1" max="120"></div>
                        <div class="col-md-3"><label class="form-label">Down payment (%)</label><input class="form-control" name="down_payment_percent" type="number" min="0" max="100" step="0.01"></div>
                        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Reschedule</button></div>
                    </form>
                </details>
            </div>
        @elseif(bccomp((string)$paid,'0.00',2)>0)
            <div class="p-3 border-top text-secondary">Schedule is locked after the first payment.</div>
        @endif
    </div>
@endif

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card mb-4">
            <div class="card-head">
                <div><h2 class="section-title">Items</h2><p class="section-sub">Order details</p></div>
                @if(auth()->user()->role !== 'Operational Staff')
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#paymentModal">Record payment</button>
                @endif
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Item</th><th>Quantity</th><th>Rate</th><th>Line total</th></tr></thead>
                    <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->description }}</strong>
                                @php
                                    $values = json_decode($item->custom_fields ?: '[]', true) ?: [];
                                @endphp
                                @foreach($itemFields as $field)
                                    @if(array_key_exists($field->key, $values) && $values[$field->key] !== '')
                                        <small class="d-block text-secondary">
                                            {{ $field->label }}: {{ is_array($values[$field->key]) ? implode(', ', $values[$field->key]) : $values[$field->key] }}
                                        </small>
                                    @endif
                                @endforeach
                            </td>
                            <td>{{ number_format($item->quantity) }}</td>
                            <td>{{ number_format((float)$item->unit_price,2) }}</td>
                            <td><strong>{{ number_format((float)$item->line_total,2) }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if(auth()->user()->role !== 'Operational Staff')
            <div class="card">
                <div class="card-head"><h2 class="section-title">Payment history</h2></div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Notes</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                        @forelse($payments as $payment)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($payment->paid_at)->format('d M Y · h:i A') }}</td>
                                <td>{{ $payment->method }}</td>
                                <td>{{ $payment->reference ?: '—' }}</td>
                                <td>{{ $payment->notes ?: '—' }}</td>
                                <td class="text-end">{{ number_format((float)$payment->amount,2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center p-3">No payments recorded.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <div class="col-xl-4">
        <div class="card p-4">
            <h2 class="section-title">Order status</h2>
            <form method="post" action="/orders/{{ $record->id }}">
                @csrf
                <label class="form-label">Status</label>
                <select class="form-select mb-3" name="status">
                    @foreach(['Pending','In Production','Ready for Delivery','Delivered','Cancelled'] as $status)
                        <option @selected($record->status === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary w-100">Save status</button>
            </form>

            @php
                $orderValues = json_decode($record->custom_fields ?: '[]', true) ?: [];
            @endphp
            @foreach($orderFields as $field)
                @if(array_key_exists($field->key,$orderValues) && $orderValues[$field->key] !== '')
                    <div class="mt-3">
                        <span class="detail-label">{{ $field->label }}</span>
                        <div class="detail-value">{{ is_array($orderValues[$field->key]) ? implode(', ',$orderValues[$field->key]) : $orderValues[$field->key] }}</div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</div>

@if(auth()->user()->role !== 'Operational Staff')
    @php
        $paymentDefault = $balance;
        if (!empty($installmentSchedule)) {
            foreach ($installmentSchedule as $installmentRow) {
                if (bccomp((string)($installmentRow['remaining'] ?? '0'), '0.00', 2) > 0) {
                    $paymentDefault = (string)$installmentRow['remaining'];
                    break;
                }
            }
        }
    @endphp
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true" data-modal-key="order-payment">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="/payments/customer">
                    @csrf
                    <input type="hidden" name="_payment_form" value="1">
                    <input type="hidden" name="party_id" value="{{ $record->customer_id }}">
                    <input type="hidden" name="order_id" value="{{ $record->id }}">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5">Record payment</h2>
                        <button class="btn-close" data-bs-dismiss="modal" type="button"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Amount</label>
                        <input class="form-control mb-3" type="number" step="0.01" min="0.01" max="{{ $balance }}" name="amount" value="{{ old('_payment_form') ? old('amount') : number_format((float)$paymentDefault, 2, '.', '') }}" required>
                        @error('amount')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                        <label class="form-label">Date</label>
                        <input class="form-control mb-3" type="datetime-local" name="paid_at" value="{{ old('_payment_form') ? old('paid_at') : now()->format('Y-m-d\TH:i') }}" required>
                        <label class="form-label">Method</label>
                        <select class="form-select mb-3" name="method">
                            @foreach(['Cash','Bank Transfer','Cheque','Other'] as $method)
                                <option @selected(old('_payment_form') ? old('method') === $method : $method === 'Cash')>{{ $method }}</option>
                            @endforeach
                        </select>
                        <label class="form-label">Reference</label>
                        <input class="form-control mb-3" name="reference" value="{{ old('_payment_form') ? old('reference') : '' }}">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes">{{ old('_payment_form') ? old('notes') : '' }}</textarea>
                    </div>
                    <div class="modal-footer"><button class="btn btn-primary">Save payment</button></div>
                </form>
            </div>
        </div>
    </div>
@endif

@if(old('_payment_form'))
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('paymentModal');
    if (modal && window.bootstrap) window.bootstrap.Modal.getOrCreateInstance(modal).show();
});
</script>
@endif

<script>
    // Bootstrap modals must not remain inside transformed app-shell containers.
    // Moving it to document.body restores fixed positioning and stacking above the backdrop.
    (() => {
        const modal = document.getElementById('paymentModal');
        if (modal) document.body.appendChild(modal);
    })();
</script>
