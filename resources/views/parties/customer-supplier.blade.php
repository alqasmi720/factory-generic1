@php($isCustomer=$page==='customer')
<div class="heading">
    <div>
        <h1>{{$record->name}}</h1>
        <p>{{$record->business_name?:'Customer / Supplier profile'}} · <span class="pill">{{$record->code}}</span> · {{$record->phone?:'No phone recorded'}}</p>
    </div>
    <div class="quick">
        <a class="btn btn-outline-secondary" href="/?page_name={{ $isCustomer ? 'new-customer' : 'new-supplier' }}&id={{$record->id}}">
            <i class="bi bi-pencil"></i>Edit
        </a>
        <form method="post" action="/parties/{{ $isCustomer ? 'customer' : 'supplier' }}/{{$record->id}}/archive" onsubmit="return confirm(&quot;Change active status for this record?&quot;)">
            @csrf
            <button class="btn btn-outline-secondary">{{$record->active?'Archive':'Restore'}}</button>
        </form>
        @if($isCustomer)
            <a class="btn btn-primary" href="/?page_name=new-order&customer_id={{$record->id}}"><i class="bi bi-plus-lg"></i>New Order</a>
            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#customerPaymentModal"><i class="bi bi-cash"></i>Record Payment</button>
        @else
            <a class="btn btn-outline-primary" href="/?page_name=new-purchase&supplier_id={{$record->id}}"><i class="bi bi-plus-lg"></i>Record Purchase</a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#supplierPaymentModal"><i class="bi bi-cash"></i>Record Payment</button>
        @endif
    </div>
</div>

@php($list=$isCustomer?$orders:$purchases)
@php($total=$isCustomer?$list->where('status','!=','Cancelled')->sum('total'):$list->where('status','Open')->sum('total'))
@php($paid=$isCustomer?$ledger->customerPayments($record->id):$ledger->supplierPayments($record->id))
@php($outstanding=$isCustomer?$ledger->customerBalance($record->id):$ledger->supplierBalance($record->id))

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-soft.kpi label="{{$isCustomer?'Total Billed':'Total Purchases'}}" value="{{ $currencyCode }} {{number_format($total,2)}}" icon="bi-receipt" gradient="info" />
    </div>
    <div class="col-md-4">
        <x-soft.kpi label="Total Paid" value="{{ $currencyCode }} {{number_format($paid,2)}}" icon="bi-check2-circle" gradient="emerald" />
    </div>
    <div class="col-md-4">
        <x-soft.kpi label="{{$isCustomer?'Outstanding Balance':'Outstanding Payable'}}" value="{{ $currencyCode }} {{number_format((float)$outstanding,2)}}" icon="bi-wallet2" gradient="amber" />
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">{{$isCustomer?'Order history':'Purchase history'}}</h2>
                    <p class="section-sub">Recent activity for {{$record->name}}</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Date</th>
                            <th>{{$isCustomer?'Status':'Description'}}</th>
                            <th>Total</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($list as $r)
                            @php($p=(string)($paidByDoc[$r->id]??($isCustomer?$ledger->orderPaid($r->id):$ledger->purchasePaid($r->id))))
                            @php($docBal=bccomp((string)$r->total,$p,2)>0?bcsub((string)$r->total,$p,2):'0.00')
                            <tr>
                                <td>
                                    @if($isCustomer)<a href="/?page_name=order&id={{$r->id}}">{{$r->number}}</a>
                                    @else<a href="/?page_name=purchase&id={{$r->id}}">{{$r->number}}</a>@endif
                                </td>
                                <td>{{\Carbon\Carbon::parse($isCustomer?$r->ordered_at:$r->purchased_at)->format('d M Y')}}</td>
                                <td>
                                    @if($isCustomer)<span class="status {{Str::slug($r->status)}}">{{$r->status}}</span>
                                    @else{{$r->description}}@endif
                                </td>
                                <td>{{ $currencyCode }} {{number_format((float)$r->total,2)}}</td>
                                <td class="balance">{{ $currencyCode }} {{number_format((float)$docBal,2)}}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-soft.empty icon="bi-inbox" title="No activity yet" message="No {{$isCustomer?'orders':'purchases'}} recorded yet." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Payment history</h2>
                    <p class="section-sub">Transactions on this account</p>
                </div>
            </div>
            <div class="card-body">
                @forelse($payments as $p)
                    <div class="d-flex justify-content-between align-items-start border-bottom py-3 gap-2">
                        <span class="min-w-0">
                            <strong class="d-block">{{\Carbon\Carbon::parse($p->paid_at)->format('d M Y')}}</strong>
                            <small class="text-secondary d-block">{{$p->method}} · {{$isCustomer?($p->order_number?:'Unallocated') : ($p->purchase_number?:'Unallocated')}} · {{$p->reference?:'No reference'}}</small>
                            <a class="d-inline-block small mt-1" href="/documents/payments/{{$isCustomer?'customer':'supplier'}}/{{$p->id}}/receipt" target="_blank">Receipt {{$p->number}}</a>
                        </span>
                        <strong class="tabular-nums text-nowrap">{{ $currencyCode }} {{number_format($p->allocated_amount??$p->amount,2)}}</strong>
                    </div>
                @empty
                    <x-soft.empty icon="bi-credit-card" title="No payments recorded" message="Payments on this account will appear here." />
                @endforelse
            </div>
        </div>
    </div>
</div>

@if(!$isCustomer)
<div class="modal fade" id="supplierPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="/supplier-payments">@csrf
                <input type="hidden" name="supplier_id" value="{{$record->id}}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Record supplier payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="notice mb-3">Outstanding payable: <strong class="tabular-nums">{{ $currencyCode }} {{number_format((float)$outstanding,2)}}</strong></div>
                    <div class="mb-3">
                        <label class="form-label">Purchase (optional allocation)</label>
                        <select class="form-select" name="purchase_id">
                            <option value="">Unallocated payment</option>
                            @foreach($purchases as $purchase)
                                @if($purchase->status==='Open')
                                    <option value="{{$purchase->id}}">{{$purchase->number}} · {{ $currencyCode }} {{number_format($purchase->total,2)}}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount ({{ $currencyCode }})</label>
                        <input class="form-control" type="number" min=".01" step=".01" name="amount" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date and time</label>
                        <input class="form-control" type="datetime-local" name="paid_at" value="{{now()->format('Y-m-d\TH:i')}}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Method</label>
                        <select class="form-select" name="method"><option>Cash</option><option>Bank transfer</option><option>Cheque</option><option>Other</option></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reference</label>
                        <input class="form-control" name="reference">
                    </div>
                    <label class="form-label">Notes</label>
                    <textarea class="form-control" name="notes"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Save payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($page==='customer')
<div class="modal fade" id="customerPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="/payments/customer">@csrf
                <input type="hidden" name="party_id" value="{{$record->id}}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Record customer payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Allocate to order (optional)</label>
                        <select class="form-select" name="order_id">
                            <option value="">Unallocated advance</option>
                            @foreach($orders as $o)
                                @if($o->status!=='Cancelled')
                                    <option value="{{$o->id}}">{{$o->number}} · {{number_format(max(0,(float)bcsub((string)$o->total,(string)($paidByDoc[$o->id]??$ledger->orderPaid($o->id)),2)),2)}} due</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount ({{ $currencyCode }})</label>
                        <input class="form-control" name="amount" type="number" min=".01" step=".01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date and time</label>
                        <input class="form-control" type="datetime-local" name="paid_at" value="{{now()->format('Y-m-d\TH:i')}}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Method</label>
                        <select class="form-select" name="method"><option>Cash</option><option>Bank transfer</option><option>Cheque</option><option>Other</option></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reference</label>
                        <input class="form-control" name="reference">
                    </div>
                    <label class="form-label">Notes</label>
                    <textarea class="form-control" name="notes"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Save payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
