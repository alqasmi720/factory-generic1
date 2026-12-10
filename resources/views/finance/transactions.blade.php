<div class="heading">
    <div>
        <h1>Payments & transactions</h1>
        <p>Recorded customer receipts and supplier payments. Voided entries remain in the audit log.</p>
    </div>
</div>

{{-- Compact Horizontal Filter Bar --}}
<div class="card mb-4">
    <form class="filters d-flex flex-wrap gap-3 align-items-end" method="get">
        <input type="hidden" name="page_name" value="transactions">
        <div style="min-width:170px">
            <label class="form-label">From</label>
            <input class="form-control" type="date" name="from" value="{{request('from')}}">
        </div>
        <div style="min-width:170px">
            <label class="form-label">To</label>
            <input class="form-control" type="date" name="to" value="{{request('to')}}">
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary">Filter</button>
            @if(request('from') || request('to'))
                <a href="/?page_name=transactions" class="btn btn-light">Reset</a>
            @endif
        </div>
    </form>
</div>

{{-- Full-width Sections so Columns and Actions Never Clip --}}
<div class="d-flex flex-column gap-4">
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="section-title">Customer receipts</h2>
                <p class="section-sub">Incoming customer payments, printable PDF receipts, and invoice allocations.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th>Amount</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customerTransactions as $t)
                        <tr>
                            <td><span class="pill">{{$t->number}}</span></td>
                            <td><a href="/?page_name=customer&id={{$t->customer_id}}">{{$t->party_name}}</a></td>
                            <td>{{\Carbon\Carbon::parse($t->paid_at)->format('d M Y')}}</td>
                            <td>{{$t->method}}</td>
                            <td class="text-secondary">{{$t->reference?:'—'}}</td>
                            <td><strong>{{ $currencyCode }} {{number_format($t->amount,2)}}</strong></td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-2 flex-wrap justify-content-end">
                                    <a class="btn btn-sm btn-light" href="/documents/payments/customer/{{$t->id}}/receipt.pdf" target="_blank">Receipt PDF</a>
                                    <a class="btn btn-sm btn-outline-primary" href="/?page_name=allocate&type=customer&payment_id={{$t->id}}">Allocate</a>
                                    <details class="d-inline-block text-start">
                                        <summary class="btn btn-sm btn-outline-secondary text-danger">Void</summary>
                                        <form method="post" action="/payments/customer/{{$t->id}}/void" class="d-flex gap-2 mt-2">
                                            @csrf
                                            <input class="form-control form-control-sm" name="reason" placeholder="Reason (5+ chars)" minlength="5" required style="min-width:170px">
                                            <button class="btn btn-sm btn-danger">Confirm</button>
                                        </form>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-soft.empty icon="bi-cash-coin" title="No customer receipts found" message="No receipts match the selected date range." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{$customerTransactions->links()}}</div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="section-title">Supplier payments</h2>
                <p class="section-sub">Outgoing payments to suppliers and purchase invoice allocations.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Payment</th>
                        <th>Supplier</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th>Amount</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($supplierTransactions as $t)
                        <tr>
                            <td><span class="pill">{{$t->number}}</span></td>
                            <td><a href="/?page_name=supplier&id={{$t->supplier_id}}">{{$t->party_name}}</a></td>
                            <td>{{\Carbon\Carbon::parse($t->paid_at)->format('d M Y')}}</td>
                            <td>{{$t->method}}</td>
                            <td class="text-secondary">{{$t->reference?:'—'}}</td>
                            <td><strong>{{ $currencyCode }} {{number_format($t->amount,2)}}</strong></td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-2 flex-wrap justify-content-end">
                                    <a class="btn btn-sm btn-light" href="/documents/payments/supplier/{{$t->id}}/receipt.pdf" target="_blank">Receipt PDF</a>
                                    <a class="btn btn-sm btn-outline-primary" href="/?page_name=allocate&type=supplier&payment_id={{$t->id}}">Allocate</a>
                                    <details class="d-inline-block text-start">
                                        <summary class="btn btn-sm btn-outline-secondary text-danger">Void</summary>
                                        <form method="post" action="/payments/supplier/{{$t->id}}/void" class="d-flex gap-2 mt-2">
                                            @csrf
                                            <input class="form-control form-control-sm" name="reason" placeholder="Reason (5+ chars)" minlength="5" required style="min-width:170px">
                                            <button class="btn btn-sm btn-danger">Confirm</button>
                                        </form>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-soft.empty icon="bi-cash-stack" title="No supplier payments found" message="No supplier payments match the selected date range." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{$supplierTransactions->links()}}</div>
    </div>
</div>
