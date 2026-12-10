<div class="heading">
    <div>
        <h1>{{$record->number}}</h1>
        <p>
            @if($supplier)
                <a class="party-link" href="/?page_name=supplier&id={{$supplier->id}}">{{$supplier->name}}</a> ·
            @endif
            Purchased {{\Carbon\Carbon::parse($record->purchased_at)->format('d M Y')}}
        </p>
    </div>
    <div class="quick">
        <span class="status {{Str::slug($record->status)}}">{{$record->status}}</span>
        <a class="btn btn-outline-secondary" href="/?page_name=purchases"><i class="bi bi-arrow-left"></i>Back to purchases</a>
        @if($record->hasReceipt())
            <a class="btn btn-outline-primary" href="{{ route('purchases.receipt', ['id' => $record->id, 'download' => 1]) }}">
                <i class="bi bi-download"></i>Download receipt
            </a>
        @endif
        <a class="btn btn-outline-primary" target="_blank" href="{{ route('purchases.print', $record->id) }}">
            <i class="bi bi-file-earmark-pdf"></i>Download PDF / Print
        </a>
        <span class="small text-secondary align-self-center">Choose “Save as PDF” as the printer.</span>
        @if(!$hasPayments && in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
            <form method="post" action="{{ route('purchases.delete', $record->id) }}" onsubmit="return confirm('Delete this purchase record? Any attached receipt will also be removed.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i>Delete</button>
            </form>
        @endif
    </div>
</div>

@php($purchaseBalance = bccomp((string)$record->total, (string)$paid, 2) > 0 ? bcsub((string)$record->total, (string)$paid, 2) : '0.00')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-soft.kpi label="Purchase total" value="{{ $currencyCode }} {{number_format((float)$record->total, 2)}}" icon="bi-bag" gradient="info" />
    </div>
    <div class="col-md-4">
        <x-soft.kpi label="Total paid" value="{{ $currencyCode }} {{number_format((float)$paid, 2)}}" icon="bi-check2-circle" gradient="emerald" />
    </div>
    <div class="col-md-4">
        <x-soft.kpi label="Outstanding" value="{{ $currencyCode }} {{number_format((float)$purchaseBalance, 2)}}" icon="bi-wallet2" gradient="amber" />
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-xl-8 d-flex flex-column gap-4">
        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="section-title mb-1">Purchase details</h2>
                    <p class="section-sub mb-0">Supplier invoice summary and notes</p>
                </div>
                <div class="d-flex gap-2 flex-wrap justify-content-end">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#purchaseEditModal">
                        <i class="bi bi-pencil-square"></i>Edit purchase
                    </button>
                    @if($supplier && $record->status === 'Open' && (float) $purchaseBalance > 0)
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#purchasePaymentModal">
                            <i class="bi bi-cash-coin"></i>Record payment
                        </button>
                    @endif
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <span class="detail-label">Supplier</span>
                    <div class="detail-value">{{$supplier?->name ?? 'Unknown supplier'}}</div>
                    @if($supplier?->code)<small class="text-secondary">{{$supplier->code}}</small>@endif
                </div>
                <div class="col-md-6">
                    <span class="detail-label">Purchase date</span>
                    <div class="detail-value">{{\Carbon\Carbon::parse($record->purchased_at)->format('d M Y')}}</div>
                </div>
                <div class="col-12">
                    <span class="detail-label">Description</span>
                    <div class="detail-value">{{$record->description}}</div>
                </div>
                <div class="col-12">
                    <span class="detail-label">Notes</span>
                    <div class="detail-value fw-normal text-secondary" style="line-height: 1.55;">{{$record->notes ?: 'No notes recorded'}}</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="section-title">Payment allocations</h2>
                    <p class="section-sub">Supplier payments applied to this purchase</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Receipt #</th>
                            <th>Date / time</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th class="text-end">Allocated amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $p)
                            <tr>
                                <td><span class="pill">{{$p->number}}</span></td>
                                <td>{{\Carbon\Carbon::parse($p->paid_at)->format('d M Y · h:i A')}}</td>
                                <td>{{$p->method}}</td>
                                <td>{{$p->reference ?: '—'}}</td>
                                <td class="text-end"><strong>{{ $currencyCode }} {{number_format((float)($p->allocated_amount ?? $p->amount), 2)}}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-soft.empty icon="bi-credit-card" title="No payments allocated" message="Payments recorded or allocated to this purchase will appear here." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card p-4">
            <h2 class="section-title mb-1">Supplier receipt</h2>
            <p class="section-sub mb-3">Uploaded bill image or PDF document</p>

            @if($record->hasReceipt())
                @if($record->isImageReceipt())
                    <a href="{{ route('purchases.receipt', $record->id) }}" target="_blank" class="d-block mb-3 rounded-4 overflow-hidden" style="background: var(--soft-canvas); border: 1px solid var(--soft-border);">
                        <img
                            src="{{ route('purchases.receipt', $record->id) }}"
                            alt="Receipt for {{ $record->number }}"
                            class="w-100 d-block"
                            style="max-height: 360px; object-fit: contain;"
                        >
                    </a>
                @else
                    <div class="p-4 mb-3 rounded-4 text-center" style="background: var(--soft-canvas); border: 1px solid var(--soft-border);">
                        <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 42px;"></i>
                        <div class="fw-bold mt-2" style="color: var(--soft-ink);">PDF Supplier Receipt</div>
                        <div class="small text-secondary">Click Open below to view in browser</div>
                    </div>
                @endif

                <div class="mb-3">
                    <span class="detail-label">Filename</span>
                    <div class="detail-value text-truncate" title="{{ $record->receipt_original_name }}">{{ $record->receipt_original_name ?: basename($record->receipt_path) }}</div>
                    @if($record->formattedReceiptSize())
                        <small class="text-secondary tabular-nums">{{ $record->formattedReceiptSize() }}</small>
                    @endif
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('purchases.receipt', $record->id) }}" target="_blank" class="btn btn-outline-primary flex-grow-1">
                        <i class="bi bi-box-arrow-up-right"></i>Open
                    </a>
                    <a href="{{ route('purchases.receipt', ['id' => $record->id, 'download' => 1]) }}" class="btn btn-outline-secondary flex-grow-1">
                        <i class="bi bi-download"></i>Download
                    </a>
                </div>
            @else
                <x-soft.empty icon="bi-receipt" title="No receipt attached" message="No supplier receipt image or PDF was uploaded for this purchase." />
            @endif
        </div>
    </div>
</div>

<div class="modal fade" id="purchaseEditModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="false" style="z-index: 2000;">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="{{ route('purchases.update', $record->id) }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit purchase {{ $record->number }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if($errors->purchaseEdit->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">@foreach($errors->purchaseEdit->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="editPurchaseSupplier">Supplier</label>
                            <select class="form-select @error('supplier_id', 'purchaseEdit') is-invalid @enderror" id="editPurchaseSupplier" name="supplier_id" required>
                                @foreach($supplierList as $supplierOption)
                                    <option value="{{ $supplierOption->id }}" @selected(old('supplier_id', $record->supplier_id) == $supplierOption->id)>{{ $supplierOption->code }} · {{ $supplierOption->name }}</option>
                                @endforeach
                            </select>
                            @error('supplier_id', 'purchaseEdit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if($hasPayments)<small class="text-secondary">Supplier cannot be changed once a payment has been recorded.</small>@endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editPurchaseDate">Purchase date</label>
                            <input class="form-control @error('purchased_at', 'purchaseEdit') is-invalid @enderror" id="editPurchaseDate" type="date" name="purchased_at" value="{{ old('purchased_at', $record->purchased_at->format('Y-m-d')) }}" required>
                            @error('purchased_at', 'purchaseEdit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="editPurchaseDescription">Description</label>
                            <input class="form-control @error('description', 'purchaseEdit') is-invalid @enderror" id="editPurchaseDescription" name="description" maxlength="180" value="{{ old('description', $record->description) }}" required>
                            @error('description', 'purchaseEdit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editPurchaseTotal">Total amount ({{ $currencyCode }})</label>
                            <input class="form-control tabular-nums @error('total', 'purchaseEdit') is-invalid @enderror" id="editPurchaseTotal" type="number" name="total" min=".01" step=".01" value="{{ old('total', $record->total) }}" required>
                            @error('total', 'purchaseEdit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-secondary">Cannot be less than payments already recorded ({{ number_format((float) $paid, 2) }} {{ $currencyCode }}).</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editPurchaseReceipt">Supplier receipt</label>
                            <input class="form-control @error('receipt', 'purchaseEdit') is-invalid @enderror" id="editPurchaseReceipt" type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf">
                            @error('receipt', 'purchaseEdit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-secondary">Leave empty to keep the current receipt. Uploading a file replaces it.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="editPurchaseNotes">Notes</label>
                            <textarea class="form-control @error('notes', 'purchaseEdit') is-invalid @enderror" id="editPurchaseNotes" name="notes" rows="3">{{ old('notes', $record->notes) }}</textarea>
                            @error('notes', 'purchaseEdit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($supplier && $record->status === 'Open' && (float) $purchaseBalance > 0)
    <div class="modal fade" id="purchasePaymentModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="false" style="z-index: 2000;">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="/supplier-payments">
                    @csrf
                    <input type="hidden" name="_payment_form" value="1">
                    <input type="hidden" name="supplier_id" value="{{ $supplier->id }}">
                    <input type="hidden" name="purchase_id" value="{{ $record->id }}">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Record payment for {{ $record->number }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if(old('_payment_form') && $errors->default->any())
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">@foreach($errors->default->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif
                        <div class="notice mb-3">
                            Remaining for this purchase:
                            <strong class="tabular-nums">{{ $currencyCode }} {{ number_format((float) $purchaseBalance, 2) }}</strong>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="purchasePaymentAmount">Amount ({{ $currencyCode }})</label>
                            <input class="form-control" id="purchasePaymentAmount" name="amount" type="number" step=".01" min=".01" max="{{ $purchaseBalance }}" value="{{ old('_payment_form') ? old('amount') : '' }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="purchasePaymentDate">Date and time</label>
                            <input class="form-control" id="purchasePaymentDate" type="datetime-local" name="paid_at" value="{{ old('_payment_form') ? old('paid_at', now()->format('Y-m-d\TH:i')) : now()->format('Y-m-d\TH:i') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="purchasePaymentMethod">Payment method</label>
                            <select class="form-select" id="purchasePaymentMethod" name="method" required>
                                <option @selected(old('_payment_form') && old('method') === 'Cash')>Cash</option>
                                <option @selected(old('_payment_form') && old('method') === 'Bank transfer')>Bank transfer</option>
                                <option @selected(old('_payment_form') && old('method') === 'Cheque')>Cheque</option>
                                <option @selected(old('_payment_form') && old('method') === 'Other')>Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="purchasePaymentReference">Reference</label>
                            <input class="form-control" id="purchasePaymentReference" name="reference" value="{{ old('_payment_form') ? old('reference') : '' }}">
                        </div>
                        <div>
                            <label class="form-label" for="purchasePaymentNotes">Notes</label>
                            <textarea class="form-control" id="purchasePaymentNotes" name="notes" rows="2">{{ old('_payment_form') ? old('notes') : '' }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

<script>
    // Bootstrap modals must sit outside transformed app-shell containers; otherwise
    // the backdrop can paint above the dialog and make the form appear frozen.
    ['purchaseEditModal', 'purchasePaymentModal'].forEach((id) => {
        const modal = document.getElementById(id);
        if (modal) document.body.appendChild(modal);
    });
</script>

@if(old('_payment_form') && $errors->default->any())
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('purchasePaymentModal');
            if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    </script>
@endif
