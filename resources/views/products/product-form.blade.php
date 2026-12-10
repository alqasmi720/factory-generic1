<div class="heading">
    <div>
        <h1>{{ $editingProduct ? 'Edit product' : 'Add product' }}</h1>
        <p>{{ $editingProduct ? 'Update the catalog entry.' : 'Add a reusable item to the catalog.' }}</p>
    </div>
    <a class="btn btn-outline-secondary" href="/?page_name=products"><i class="bi bi-arrow-left"></i>Back to products</a>
</div>

<div class="row g-4 align-items-start">
    <div class="col-xl-8">
        <form method="post" action="/products" class="card p-4">
            @csrf
            @if($editingProduct)
                <input type="hidden" name="id" value="{{ $record->id }}">
            @endif

            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Product Code / SKU *</label>
                    <input class="form-control @error('product_code') is-invalid @enderror"
                           name="product_code"
                           value="{{ old('product_code', $record->product_code ?? $suggestedProductCode) }}"
                           maxlength="60"
                           required
                           placeholder="e.g. ITEM-001">
                    @error('product_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-7">
                    <label class="form-label">Product Name *</label>
                    <input class="form-control @error('name') is-invalid @enderror"
                           name="name"
                           value="{{ old('name', $record->name ?? '') }}"
                           maxlength="180"
                           required
                           placeholder="e.g. Example Item">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Status *</label>
                    <select class="form-select @error('active') is-invalid @enderror" name="active" required>
                        <option value="1" @selected(old('active', $record->active ?? true))>Active</option>
                        <option value="0" @selected(!old('active', $record->active ?? true))>Inactive</option>
                    </select>
                    @error('active')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea class="form-control @error('description') is-invalid @enderror"
                              name="description"
                              rows="3"
                              maxlength="4000"
                              placeholder="Optional product specifications or notes">{{ old('description', $record->description ?? '') }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary">
                    <i class="bi bi-check2 me-1"></i>{{ $editingProduct ? 'Save Changes' : 'Save Product' }}
                </button>
                <a class="btn btn-outline-secondary" href="{{ $editingProduct ? '/?page_name=product&id=' . $record->id : '/?page_name=products' }}">Cancel</a>
            </div>
        </form>
    </div>

    <div class="col-xl-4">
        <div class="card p-4">
            <h2 class="section-title mb-2">Catalog notes</h2>
            <p class="section-sub mb-3">Use the catalog to keep a reusable list of items and services.</p>
            <div class="notice">
                Historical orders store a snapshot of product details at the time of ordering, so editing a product later will not alter past order records.
            </div>
        </div>
    </div>
</div>
