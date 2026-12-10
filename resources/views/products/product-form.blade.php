<div class="heading">
    <div>
        <h1>{{ $editingProduct ? 'Edit product' : 'Add product' }}</h1>
        <p>{{ $editingProduct ? 'Update product specifications and status.' : 'Register a product in the centralized master catalog.' }}</p>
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
                           placeholder="e.g. FB-001">
                    @error('product_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-7">
                    <label class="form-label">Product Name *</label>
                    <input class="form-control @error('name') is-invalid @enderror"
                           name="name"
                           value="{{ old('name', $record->name ?? '') }}"
                           maxlength="180"
                           required
                           placeholder="e.g. Kraft Shopping Bag">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="form-label">Product Type *</label>
                        <button type="button" class="btn btn-link btn-sm p-0 mb-1 text-decoration-none" data-bs-toggle="modal" data-bs-target="#quickProductTypeModal">
                            + Add type
                        </button>
                    </div>
                    <select class="form-select @error('product_type_id') is-invalid @enderror" name="product_type_id" id="productTypeSelect" required>
                        <option value="">Select product type</option>
                        @foreach($productTypes as $pt)
                            <option value="{{ $pt->id }}" @selected(old('product_type_id', $record->product_type_id ?? '') == $pt->id)>
                                {{ $pt->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Status *</label>
                    <select class="form-select @error('status') is-invalid @enderror" name="status" required>
                        <option value="active" @selected(old('status', $record->status ?? 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $record->status ?? 'active') === 'inactive')>Inactive</option>
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Paper Grade</label>
                    <input class="form-control @error('paper_grade') is-invalid @enderror"
                           name="paper_grade"
                           list="paperGradesList"
                           value="{{ old('paper_grade', $record->paper_grade ?? '') }}"
                           maxlength="120"
                           placeholder="e.g. 80 GSM, 100 GSM">
                    <datalist id="paperGradesList">
                        @foreach($paperGrades as $grade)
                            <option value="{{ $grade }}">
                        @endforeach
                    </datalist>
                    @error('paper_grade')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Paper Type</label>
                    <input class="form-control @error('paper_type') is-invalid @enderror"
                           name="paper_type"
                           list="paperTypesList"
                           value="{{ old('paper_type', $record->paper_type ?? '') }}"
                           maxlength="120"
                           placeholder="e.g. Kraft, Art Paper, Duplex">
                    <datalist id="paperTypesList">
                        @foreach($paperTypes as $pType)
                            <option value="{{ $pType }}">
                        @endforeach
                    </datalist>
                    @error('paper_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
            <h2 class="section-title mb-2">Catalog Notes</h2>
            <p class="section-sub mb-3">Products saved here can be searched and selected directly when creating customer orders.</p>
            <div class="notice">
                Historical orders store a snapshot of product details at the time of ordering, so editing a product later will not alter past order records.
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="quickProductTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="/product-types" id="quickProductTypeForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Product Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Product Type Name *</label>
                    <input type="text" name="name" id="quickProductTypeName" class="form-control" required maxlength="120" placeholder="e.g. Shopping Bag">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('quickProductTypeForm');
    const select = document.getElementById('productTypeSelect');
    const nameInput = document.getElementById('quickProductTypeName');
    if (!form || !select) return;
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const button = e.submitter || form.querySelector('button[type="submit"]');
        const spinner = document.createElement('span');
        spinner.className = 'submit-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        button?.classList.add('is-submitting');
        button?.setAttribute('aria-busy', 'true');
        button?.appendChild(spinner);
        if (button) button.disabled = true;

        try {
            const res = await fetch('/product-types', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ name: nameInput.value }),
            });
            if (res.ok) {
                const type = await res.json();
                const opt = new Option(type.name, type.id, true, true);
                select.add(opt);
                nameInput.value = '';
                bootstrap.Modal.getInstance(document.getElementById('quickProductTypeModal'))?.hide();
                if (button) {
                    button.disabled = false;
                    button.classList.remove('is-submitting');
                    button.removeAttribute('aria-busy');
                }
                spinner.remove();
                return;
            }
        } catch (error) {
            // Fall back to the standard form response when the local request fails.
        }

        if (button) {
            button.disabled = false;
            button.classList.remove('is-submitting');
            button.removeAttribute('aria-busy');
        }
        spinner.remove();
        form.submit();
    });
})();
</script>
