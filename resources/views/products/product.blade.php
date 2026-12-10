<div class="heading">
    <div>
        <h1>{{ $record->name }}</h1>
        <p><span class="pill">{{ $record->product_code }}</span> · {{ $record->productType?->name ?? $record->product_type }}</p>
    </div>
    <div class="quick">
        <span class="status {{ $record->active ? 'Delivered' : 'Cancelled' }}">
            {{ $record->active ? 'Active' : 'Inactive' }}
        </span>
        @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
            <a href="/?page_name=edit-product&id={{ $record->id }}" class="btn btn-outline-primary">
                <i class="bi bi-pencil"></i>Edit Product
            </a>
            <form method="post" action="/products/{{ $record->id }}/toggle-status" class="d-inline">
                @csrf
                <button type="submit" class="btn {{ $record->active ? 'btn-outline-secondary' : 'btn-primary' }}">
                    {{ $record->active ? 'Deactivate' : 'Activate' }}
                </button>
            </form>
        @endif
        <a href="/?page_name=products" class="btn btn-outline-secondary">Back to products</a>
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-xl-4">
        <div class="card p-4">
            <h2 class="section-title mb-3">Product Specifications</h2>
            <div class="mb-3">
                <span class="detail-label">Product Code / SKU</span>
                <div class="detail-value">{{ $record->product_code }}</div>
            </div>
            <div class="mb-3">
                <span class="detail-label">Product Name</span>
                <div class="detail-value">{{ $record->name }}</div>
            </div>
            <div class="mb-3">
                <span class="detail-label">Product Type</span>
                <div class="detail-value">{{ $record->productType?->name ?? $record->product_type }}</div>
            </div>
            <div class="mb-3">
                <span class="detail-label">Paper Grade</span>
                <div class="detail-value">{{ $record->paper_grade ?: '—' }}</div>
            </div>
            <div class="mb-3">
                <span class="detail-label">Paper Type</span>
                <div class="detail-value">{{ $record->paper_type ?: '—' }}</div>
            </div>
            <div class="mb-3">
                <span class="detail-label">Description</span>
                <div class="detail-value fw-normal text-secondary">{{ $record->description ?: 'No description provided.' }}</div>
            </div>
            <div class="border-top pt-3 row g-2">
                <div class="col-6">
                    <span class="detail-label">Created</span>
                    <div class="small fw-semibold">{{ $record->created_at?->format('d M Y, h:i A') }}</div>
                </div>
                <div class="col-6">
                    <span class="detail-label">Last Updated</span>
                    <div class="small fw-semibold">{{ $record->updated_at?->format('d M Y, h:i A') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Customer Orders Using This Product</h2>
                    <p class="section-sub">Recent order lines linked to this product master record</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Qty</th>
                            @if(auth()->user()->role !== 'Operational Staff')
                                <th>Unit Price</th>
                                <th>Line Total</th>
                            @endif
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orderHistory as $oh)
                            <tr>
                                <td><a href="/?page_name=order&id={{ $oh->order_id }}">{{ $oh->order_number }}</a></td>
                                <td>{{ $oh->customer_name }}</td>
                                <td>{{ \Carbon\Carbon::parse($oh->ordered_at)->format('d M Y') }}</td>
                                <td>{{ number_format($oh->quantity) }} {{ $oh->unit }}</td>
                                @if(auth()->user()->role !== 'Operational Staff')
                                    <td>PKR {{ number_format($oh->unit_price, 2) }}</td>
                                    <td><strong>PKR {{ number_format($oh->line_total, 2) }}</strong></td>
                                @endif
                                <td><span class="status {{ Str::slug($oh->status) }}">{{ $oh->status }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <x-soft.empty icon="bi-receipt" title="No orders yet" message="No customer orders have used this product yet." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
