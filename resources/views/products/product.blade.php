<div class="heading">
    <div>
        <h1>{{ $record->name }}</h1>
        <p><span class="pill">{{ $record->product_code }}</span></p>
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
            <h2 class="section-title mb-3">Catalog Details</h2>
            <div class="mb-3">
                <span class="detail-label">Product Code / SKU</span>
                <div class="detail-value">{{ $record->product_code }}</div>
            </div>
            <div class="mb-3">
                <span class="detail-label">Product Name</span>
                <div class="detail-value">{{ $record->name }}</div>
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
        <div class="card p-4">
            <h2 class="section-title mb-2">Catalog usage</h2>
            <p class="section-sub">Catalog entries are managed independently from customer order items.</p>
        </div>
    </div>
</div>
