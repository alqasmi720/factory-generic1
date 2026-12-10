@php($isCustomer=$page==='customers')
<div class="heading">
    <div>
        <h1>{{$isCustomer?'Customers':'Suppliers'}}</h1>
        <p>Manage your {{$isCustomer?'customer relationships and account activity':'supplier contacts, purchases, and balances'}}.</p>
    </div>
    <div class="quick">
        <a href="/?page_name=new-{{ $isCustomer?'customer':'supplier' }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i>Add {{$isCustomer?'Customer':'Supplier'}}
        </a>
    </div>
</div>

<div class="card">
    <form class="filters row g-3 align-items-end" method="get">
        <input type="hidden" name="page_name" value="{{$page}}">
        <div class="col-md-6 col-lg-5">
            <label class="form-label">Search {{$isCustomer?'customers':'suppliers'}}</label>
            <div class="input-group">
                <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                <input class="form-control border-start-0" name="search" value="{{request('search')}}" placeholder="Search name, business, phone or ID">
            </div>
        </div>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-outline-secondary">Search</button>
            @if(request('search'))
                <a href="/?page_name={{$page}}" class="btn btn-light">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>{{$isCustomer?'Customer':'Supplier'}}</th>
                    <th>Contact</th>
                    <th>{{$isCustomer?'Orders':'Purchases'}}</th>
                    <th>Total Billed</th>
                    <th>Total Paid</th>
                    <th>Balance</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $r)
                    @php($stat=$rowStats[$r->id]??null)
                    @php($count=$stat['count'] ?? 0)
                    @php($total=$stat['total'] ?? 0)
                    @php($paid=$stat['paid'] ?? 0)
                    @php($bal=$stat['balance'] ?? 0)
                    <tr>
                        <td><span class="pill">{{$r->code}}</span></td>
                        <td>
                            <a href="/?page_name={{$isCustomer?'customer':'supplier'}}&id={{$r->id}}">{{$r->name}}</a>
                            @if($r->business_name)<small class="d-block text-secondary">{{$r->business_name}}</small>@endif
                        </td>
                        <td class="text-secondary">{{$r->phone?:'—'}}</td>
                        <td>{{ $count }}</td>
                        <td>{{ $currencyCode }} {{number_format((float)$total,2)}}</td>
                        <td>{{ $currencyCode }} {{number_format((float)$paid,2)}}</td>
                        <td class="balance">{{ $currencyCode }} {{number_format((float)$bal,2)}}</td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-light" href="/?page_name={{$isCustomer?'customer':'supplier'}}&id={{$r->id}}">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-soft.empty icon="bi-person-plus" title="No records found" message="Add your first {{$isCustomer?'customer':'supplier'}} to get started." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{$rows->links()}}</div>
</div>
