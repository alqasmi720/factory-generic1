<div class="heading">
    <div>
        <h1>Purchases</h1>
        <p>Supplier purchases and balances recorded by the factory.</p>
    </div>
    <a class="btn btn-primary" href="/?page_name=new-purchase"><i class="bi bi-plus-lg"></i>Record purchase</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <x-soft.kpi label="Open purchase value" value="{{ $currencyCode }} {{number_format($purchaseTotal,2)}}" icon="bi-bag" gradient="info" />
    </div>
    <div class="col-md-6">
        <x-soft.kpi label="Payments recorded" value="{{ $currencyCode }} {{number_format($supplierPaymentsTotal,2)}}" icon="bi-cash-stack" gradient="emerald" />
    </div>
</div>

<div class="card">
    <form class="filters row g-3 align-items-end" method="get">
        <input type="hidden" name="page_name" value="purchases">
        <div class="col-lg-3">
            <label class="form-label">Search</label>
            <input class="form-control" name="search" value="{{request('search')}}" placeholder="Purchase number, supplier, description">
        </div>
        <div class="col-lg-3">
            <label class="form-label">Supplier</label>
            <select class="form-select" name="supplier_id">
                <option value="">All suppliers</option>
                @foreach($suppliersList as $supplier)
                    <option value="{{$supplier->id}}" @selected(request('supplier_id')==$supplier->id)>{{$supplier->name}}</option>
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
        <div class="col-lg-2 d-flex gap-2">
            <button class="btn btn-outline-secondary flex-grow-1">Go</button>
            @if(request('search') || request('supplier_id') || request('from') || request('to'))
                <a href="/?page_name=purchases" class="btn btn-light">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Purchase</th>
                    <th>Supplier</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $purchase)
                    @php($purchasePaid=(string)($paidByPurchase[$purchase->id]??$ledger->purchasePaid($purchase->id)))
                    @php($remaining=bccomp((string)$purchase->total,$purchasePaid,2)>0?bcsub((string)$purchase->total,$purchasePaid,2):'0.00')
                    <tr>
                        <td><a href="/?page_name=purchase&id={{$purchase->id}}"><span class="pill">{{$purchase->number}}</span></a></td>
                        <td>
                            <a href="/?page_name=supplier&id={{$purchase->supplier_id}}">{{$purchase->supplier}}</a>
                            <small class="d-block text-secondary">{{$purchase->supplier_code}}</small>
                        </td>
                        <td>{{\Carbon\Carbon::parse($purchase->purchased_at)->format('d M Y')}}</td>
                        <td>
                            <span>{{$purchase->description}}</span>
                            @if(!empty($purchase->receipt_path))
                                <a href="{{ route('purchases.receipt', $purchase->id) }}" target="_blank" class="d-inline-flex align-items-center gap-1 small ms-2 text-primary text-decoration-none" title="View uploaded receipt">
                                    <i class="bi bi-paperclip"></i>Receipt
                                </a>
                            @endif
                        </td>
                        <td>{{ $currencyCode }} {{number_format((float)$purchase->total,2)}}</td>
                        <td>{{ $currencyCode }} {{number_format((float)$purchasePaid,2)}}</td>
                        <td class="balance">{{ $currencyCode }} {{number_format((float)$remaining,2)}}</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2">
                                <a class="btn btn-sm btn-outline-secondary" href="/?page_name=purchase&id={{$purchase->id}}">Details</a>
                                <a class="btn btn-sm btn-outline-primary" href="/?page_name=supplier&id={{$purchase->supplier_id}}">Supplier account</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-soft.empty icon="bi-bag" title="No purchases found" message="No purchases match these filters. Record a purchase to get started." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{$rows->links()}}</div>
</div>
