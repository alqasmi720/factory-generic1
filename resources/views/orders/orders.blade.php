<div class="heading">
    <div>
        <h1>Orders</h1>
        <p>Track production, delivery, and customer balances.</p>
    </div>
    <div class="quick">
        <a href="/?page_name=employees" class="btn btn-outline-secondary"><i class="bi bi-person-check"></i>Attendance</a>
        @if(auth()->user()->role!=='Operational Staff')
            <a href="/?page_name=expenses#expenseEntry" class="btn btn-outline-secondary"><i class="bi bi-wallet2"></i>Add expense</a>
            <a href="/?page_name=new-order" class="btn btn-primary"><i class="bi bi-plus-lg"></i>New order</a>
        @endif
    </div>
</div>

@if(auth()->user()->role!=='Operational Staff')
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <x-soft.kpi label="Total Outstanding Receivables" value="{{ $currencyCode }} {{number_format($orderReceivables,2)}}" icon="bi-wallet2" gradient="indigo" />
    </div>
    <div class="col-md-6">
        <x-soft.kpi label="Payments in selected period" value="{{ $currencyCode }} {{number_format($periodPayments,2)}}" icon="bi-arrow-down-left" gradient="emerald" />
    </div>
</div>
@endif

<div class="card">
    <form class="filters row g-3 align-items-end" method="get">
        <input type="hidden" name="page_name" value="orders">
        <div class="col-lg-3">
            <label class="form-label">Search</label>
            <input class="form-control" name="search" value="{{request('search')}}" placeholder="Order number or customer">
        </div>
        <div class="col-lg-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <option value="">All statuses</option>
                @foreach(['Pending','In Production','Ready for Delivery','Delivered','Cancelled'] as $st)
                    <option @selected(request('status')===$st)>{{$st}}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-2">
            <label class="form-label">From</label>
            <input class="form-control" type="date" name="from" value="{{request('from')}}">
        </div>
        <div class="col-lg-2">
            <label class="form-label">To</label>
            <input class="form-control" type="date" name="to" value="{{request('to')}}">
        </div>
        <div class="col-lg-3 d-flex gap-2">
            <button class="btn btn-outline-secondary flex-grow-1">Apply filters</button>
            @if(request('search') || request('status') || request('from') || request('to') || request('active'))
                <a href="/?page_name=orders" class="btn btn-light">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Date</th>
                    @foreach($listFields as $field)<th>{{ $field->label }}</th>@endforeach
                    @if(auth()->user()->role!=='Operational Staff')
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                    @endif
                    <th>Status</th>
                    @if(auth()->user()->role!=='Operational Staff')
                        <th>Payment</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    @php($paid=(string)($paidByOrder[$r->id]??$ledger->orderPaid($r->id)))
                    @php($remaining=bccomp((string)$r->total,$paid,2)>0?bcsub((string)$r->total,$paid,2):'0.00')
                    <tr>
                        <td><a href="/?page_name=order&id={{$r->id}}">{{$r->number}}</a></td>
                        <td class="fw-bold" style="background: linear-gradient(90deg, #ff758c 0%, #ff1e56 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">{{$r->customer}}</td>
                        <td>{{\Carbon\Carbon::parse($r->ordered_at)->format('d M Y')}}</td>
                        @php($orderValues = json_decode($r->custom_fields ?: '[]', true) ?: [])
                        @foreach($listFields as $field)
                            <td>{{ array_key_exists($field->key, $orderValues) ? (is_array($orderValues[$field->key]) ? implode(', ', $orderValues[$field->key]) : $orderValues[$field->key]) : '—' }}</td>
                        @endforeach
                        @if(auth()->user()->role!=='Operational Staff')
                            <td>{{ $currencyCode }} {{number_format((float)$r->total,2)}}</td>
                            <td>{{ $currencyCode }} {{number_format((float)$paid,2)}}</td>
                            <td class="balance">{{ $currencyCode }} {{number_format((float)$remaining,2)}}</td>
                        @endif
                        <td><span class="status {{Str::slug($r->status)}}">{{$r->status}}</span></td>
                        @if(auth()->user()->role!=='Operational Staff')
                            <td>
                                @if($r->status==='Cancelled')
                                    <span class="status Cancelled">Cancelled</span>
                                @else
                                    <span class="status {{ bccomp($paid,(string)$r->total,2)>=0?'Paid':(bccomp($paid,'0.00',2)>0?'Partially':'Pending') }}">
                                        {{bccomp($paid,(string)$r->total,2)>=0?'Paid':(bccomp($paid,'0.00',2)>0?'Partially Paid':'Unpaid')}}
                                    </span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{(auth()->user()->role!=='Operational Staff'?8:4)+count($listFields)}}">
                            <x-soft.empty icon="bi-inbox" title="No orders found" message="No orders match these filters." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{$rows->links()}}</div>
</div>
