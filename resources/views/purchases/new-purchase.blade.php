<div class="heading">
    <div>
        <h1>Record supplier purchase</h1>
        <p>Enter the purchase total, any payment made now, and optionally attach the supplier receipt.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/?page_name=purchases"><i class="bi bi-arrow-left"></i>Back to purchases</a>
</div>
<form method="post" action="/purchases" enctype="multipart/form-data" id="purchaseForm">@csrf
    <div class="row g-4 align-items-start">
        <div class="col-xl-8">
            <div class="card p-4">
                <h2 class="section-title mb-3">Purchase details</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Supplier *</label>
                        <select class="form-select" name="supplier_id" required>
                            <option value="">Choose supplier</option>
                            @foreach($supplierList as $supplier)
                                <option value="{{$supplier->id}}" @selected(old('supplier_id',$selectedSupplier)==$supplier->id)>{{$supplier->code}} · {{$supplier->name}}</option>
                            @endforeach
                        </select>
                        @if(!$supplierList->count())<small class="text-danger">Add a supplier before recording a purchase.</small>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Purchase date *</label>
                        <input class="form-control" type="date" name="purchased_at" value="{{old('purchased_at',now()->format('Y-m-d'))}}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description *</label>
                        <input class="form-control" name="description" value="{{old('description')}}" maxlength="180" placeholder="Paper stock, packaging materials, etc." required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Total amount ({{ $currencyCode }}) *</label>
                        <input class="form-control tabular-nums" type="number" name="total" min=".01" step=".01" value="{{old('total')}}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Payment made now ({{ $currencyCode }})</label>
                        <input class="form-control tabular-nums" type="number" name="initial_payment" min="0" step=".01" value="{{old('initial_payment',0)}}">
                        <small class="text-secondary">Cannot exceed the purchase total. Recorded as cash.</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="3">{{old('notes')}}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="purchaseReceiptInput">Supplier receipt (optional)</label>
                        <input
                            type="file"
                            id="purchaseReceiptInput"
                            name="receipt"
                            class="d-none"
                            accept="image/*,application/pdf"
                        >
                        <div
                            id="purchaseReceiptDropzone"
                            class="soft-dropzone @error('receipt') is-invalid @enderror"
                            role="button"
                            tabindex="0"
                            aria-label="Upload supplier receipt image or PDF"
                        >
                            <div id="purchaseReceiptIdle">
                                <span class="soft-dropzone-icon"><i class="bi bi-cloud-arrow-up"></i></span>
                                <div class="fw-bold" style="color: var(--soft-ink); font-size: 14px;">
                                    Drag &amp; drop supplier receipt here, or <span style="color: #7928CA;">browse</span>
                                </div>
                                <div class="small text-secondary mt-1">
                                    Supports JPG, PNG, WEBP, or PDF · Max 10 MB (camera upload supported on mobile)
                                </div>
                            </div>
                            <div id="purchaseReceiptPreview" class="soft-dropzone-preview d-none">
                                <img id="purchaseReceiptImg" src="" alt="Receipt preview" class="soft-dropzone-thumb d-none">
                                <div id="purchaseReceiptPdfIcon" class="soft-dropzone-thumb d-none align-items-center justify-content-center" style="background: rgba(245, 57, 57, 0.1); color: #DC2626; font-size: 28px;">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div id="purchaseReceiptName" class="fw-bold text-truncate" style="color: var(--soft-ink); font-size: 13.5px;"></div>
                                    <div id="purchaseReceiptMeta" class="small text-secondary tabular-nums mt-1"></div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                    <button type="button" id="purchaseReceiptReplace" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-arrow-repeat"></i>Replace
                                    </button>
                                    <button type="button" id="purchaseReceiptRemove" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div id="purchaseReceiptClientError" class="text-danger small mt-2 d-none"></div>
                        @error('receipt')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="notice mt-3">This screen records one total per purchase. Supplier payments and balances are tracked separately from inventory accounting.</div>
        </div>
        <div class="col-xl-4">
            <div class="card p-4 sticky-top" style="top:92px">
                <h2 class="section-title mb-2">Before saving</h2>
                <p class="text-secondary small mb-3">Confirm the supplier, date, description, invoice total, and optional supplier receipt before saving.</p>
                <button type="submit" id="savePurchaseBtn" class="btn btn-primary w-100" @disabled(!$supplierList->count())>
                    <i class="bi bi-check2"></i>Save purchase
                </button>
            </div>
        </div>
    </div>
</form>
<script>
(() => {
    const form = document.getElementById('purchaseForm');
    const input = document.getElementById('purchaseReceiptInput');
    const dropzone = document.getElementById('purchaseReceiptDropzone');
    const idle = document.getElementById('purchaseReceiptIdle');
    const preview = document.getElementById('purchaseReceiptPreview');
    const img = document.getElementById('purchaseReceiptImg');
    const pdfIcon = document.getElementById('purchaseReceiptPdfIcon');
    const nameEl = document.getElementById('purchaseReceiptName');
    const metaEl = document.getElementById('purchaseReceiptMeta');
    const replaceBtn = document.getElementById('purchaseReceiptReplace');
    const removeBtn = document.getElementById('purchaseReceiptRemove');
    const clientError = document.getElementById('purchaseReceiptClientError');
    const saveBtn = document.getElementById('savePurchaseBtn');

    if (!form || !input || !dropzone) return;

    const maxBytes = 10 * 1024 * 1024;
    const allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    let currentObjectUrl = null;

    const formatSize = bytes => {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
        return Math.max(1, Math.ceil(bytes / 1024)) + ' KB';
    };

    const showError = msg => {
        clientError.textContent = msg;
        clientError.classList.remove('d-none');
        dropzone.classList.add('is-invalid');
    };

    const clearError = () => {
        clientError.textContent = '';
        clientError.classList.add('d-none');
        dropzone.classList.remove('is-invalid');
    };

    const revokePreviewUrl = () => {
        if (currentObjectUrl) {
            URL.revokeObjectURL(currentObjectUrl);
            currentObjectUrl = null;
        }
    };

    const resetFile = () => {
        revokePreviewUrl();
        input.value = '';
        img.src = '';
        img.classList.add('d-none');
        pdfIcon.classList.add('d-none');
        pdfIcon.classList.remove('d-flex');
        preview.classList.add('d-none');
        idle.classList.remove('d-none');
    };

    const renderFile = file => {
        clearError();
        if (!file) {
            resetFile();
            return;
        }

        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const isImage = file.type.startsWith('image/') || ['jpg', 'jpeg', 'png', 'webp'].includes(ext);
        const isPdf = file.type === 'application/pdf' || ext === 'pdf';

        if (!isImage && !isPdf && !allowedExt.includes(ext)) {
            resetFile();
            showError('Unsupported file format. Please upload a JPG, PNG, WEBP image or PDF document.');
            return;
        }

        if (file.size > maxBytes) {
            resetFile();
            showError('File exceeds the 10 MB limit. Please choose a smaller receipt.');
            return;
        }

        revokePreviewUrl();
        nameEl.textContent = file.name;
        metaEl.textContent = (isPdf ? 'PDF document' : 'Image receipt') + ' · ' + formatSize(file.size);

        if (isImage) {
            currentObjectUrl = URL.createObjectURL(file);
            img.src = currentObjectUrl;
            img.classList.remove('d-none');
            pdfIcon.classList.add('d-none');
            pdfIcon.classList.remove('d-flex');
        } else {
            img.src = '';
            img.classList.add('d-none');
            pdfIcon.classList.remove('d-none');
            pdfIcon.classList.add('d-flex');
        }

        idle.classList.add('d-none');
        preview.classList.remove('d-none');
    };

    dropzone.addEventListener('click', e => {
        if (e.target.closest('#purchaseReceiptReplace') || e.target.closest('#purchaseReceiptRemove')) {
            return;
        }
        input.click();
    });

    dropzone.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            input.click();
        }
    });

    replaceBtn?.addEventListener('click', e => {
        e.stopPropagation();
        input.click();
    });

    removeBtn?.addEventListener('click', e => {
        e.stopPropagation();
        clearError();
        resetFile();
    });

    input.addEventListener('change', () => {
        renderFile(input.files[0] || null);
    });

    ['dragenter', 'dragover'].forEach(evt => {
        dropzone.addEventListener(evt, e => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('is-dragover');
        });
    });

    ['dragleave', 'drop'].forEach(evt => {
        dropzone.addEventListener(evt, e => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('is-dragover');
        });
    });

    dropzone.addEventListener('drop', e => {
        const droppedFile = e.dataTransfer?.files?.[0];
        if (!droppedFile) return;

        try {
            const dt = new DataTransfer();
            dt.items.add(droppedFile);
            input.files = dt.files;
        } catch (_) {
            // Fallback for browsers where DataTransfer assignment is unsupported
        }

        renderFile(droppedFile);
    });

    form.addEventListener('submit', e => {
        if (!form.checkValidity()) return;
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Saving purchase...';
        }
    });
})();
</script>
