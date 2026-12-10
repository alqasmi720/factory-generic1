<div class="heading">
    <div>
        <h1>Products</h1>
        <p>Reusable catalog of items, materials, and services.</p>
    </div>
    <div class="quick">
        @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
            <a href="/?page_name=new-product" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i>Add Product
            </a>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-soft.kpi label="Total Products" value="{{ $totalProducts }}" note="Registered in catalog" icon="bi-box-seam" gradient="info" />
    </div>
    <div class="col-md-4">
        <x-soft.kpi label="Active Products" value="{{ $activeProducts }}" note="Selectable in customer orders" icon="bi-check2-circle" gradient="emerald" />
    </div>
    <div class="col-md-4">
        <x-soft.kpi label="Inactive Products" value="{{ $inactiveProducts }}" note="Preserved for historical orders" icon="bi-pause-circle" gradient="amber" />
    </div>
</div>

<div class="card">
    <form class="filters row g-3 align-items-end" method="get" action="/">
        <input type="hidden" name="page_name" value="products">
        <div class="col-lg-3">
            <label class="form-label">Search</label>
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Code, name, description...">
        </div>
        <div class="col-lg-1">
            <label class="form-label">Status</label>
            <select class="form-select" name="status" onchange="this.form.submit()">
                <option value="all" @selected(request('status', 'all') === 'all')>All</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-lg-2 d-flex gap-2">
            <button class="btn btn-outline-secondary flex-grow-1">Filter</button>
            @if(request('search') || (request('status') && request('status') !== 'all'))
                <a href="/?page_name=products" class="btn btn-light">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Product Name</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $p)
                    <tr>
                        <td><span class="pill">{{ $p->product_code }}</span></td>
                        <td>
                            <a href="/?page_name=product&id={{ $p->id }}">{{ $p->name }}</a>
                            @if($p->description)
                                <small class="d-block text-secondary text-truncate" style="max-width: 260px;">{{ $p->description }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="status {{ $p->active ? 'Delivered' : 'Cancelled' }}">
                                {{ $p->active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <a class="btn btn-sm btn-light" href="/?page_name=product&id={{ $p->id }}">View</a>
                                @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
                                    <a class="btn btn-sm btn-outline-primary" href="/?page_name=edit-product&id={{ $p->id }}">Edit</a>
                                    <form method="post" action="/products/{{ $p->id }}/toggle-status" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $p->active ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                            {{ $p->active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-soft.empty icon="bi-box-seam" title="No products found" message="Add your first product to get started." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $products->links() }}</div>
</div>

@if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
