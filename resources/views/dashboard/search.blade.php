<div class="heading">
    <div>
        <h1>Search</h1>
        <p>Find a customer, supplier, product, or order in one place.</p>
    </div>
</div>
@if(!request('search'))
    <div class="card p-4">
        <x-soft.empty icon="bi-search" title="Search FactoryOS" message="Enter a name, phone number, business, product, or order number in the search box above." />
    </div>
@else
    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-head"><h2 class="section-title">Customers</h2></div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Name</th><th>Business / phone</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            @forelse($globalCustomers as $r)
                                <tr>
                                    <td>{{$r->name}}</td>
                                    <td class="text-secondary">{{$r->business_name?:($r->phone?:'—')}}</td>
                                    <td class="text-end"><a href="/?page_name=customer&id={{$r->id}}">Open account</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary text-center py-4">No matching customers.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-head"><h2 class="section-title">Suppliers</h2></div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Name</th><th>Business / phone</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            @forelse($globalSuppliers as $r)
                                <tr>
                                    <td>{{$r->name}}</td>
                                    <td class="text-secondary">{{$r->business_name?:($r->phone?:'—')}}</td>
                                    <td class="text-end"><a href="/?page_name=supplier&id={{$r->id}}">Open account</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-secondary text-center py-4">No matching suppliers.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @isset($globalProducts)
            <div class="col-12">
                <div class="card">
                    <div class="card-head"><h2 class="section-title">Products</h2></div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Code</th><th>Product</th><th>Type</th><th>Paper Grade</th><th>Paper Type</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($globalProducts as $r)
                                    <tr>
                                        <td><span class="pill">{{$r->product_code}}</span></td>
                                        <td><a href="/?page_name=product&id={{$r->id}}">{{$r->name}}</a></td>
                                        <td>{{$r->product_type}}</td>
                                        <td>{{$r->paper_grade?:'—'}}</td>
                                        <td>{{$r->paper_type?:'—'}}</td>
                                        <td><span class="status {{$r->active?'Delivered':'Cancelled'}}">{{$r->active?'Active':'Inactive'}}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-secondary text-center py-4">No matching products.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endisset
        <div class="col-12">
            <div class="card">
                <div class="card-head"><h2 class="section-title">Orders</h2></div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Order</th><th>Customer</th><th>Date</th>@if(auth()->user()->role!=='Operational Staff')<th>Total</th>@endif<th>Status</th></tr></thead>
                        <tbody>
                            @forelse($globalOrders as $r)
                                <tr>
                                    <td><a href="/?page_name=order&id={{$r->id}}">{{$r->number}}</a></td>
                                    <td>{{$r->customer}}</td>
                                    <td>{{\Carbon\Carbon::parse($r->ordered_at)->format('d M Y')}}</td>
                                    @if(auth()->user()->role!=='Operational Staff')<td>PKR {{number_format($r->total,2)}}</td>@endif
                                    <td><span class="status {{Str::slug($r->status)}}">{{$r->status}}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-secondary text-center py-4">No matching orders.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif
