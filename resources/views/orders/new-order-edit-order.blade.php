<div class="heading">
    <div>
        <h1>{{ $editing ? "Edit order" : "Create an order" }}</h1>
        <p>Enter the customer and product details. The server calculates the total from approved unit prices.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/?page_name=orders"><i class="bi bi-arrow-left"></i>Back to orders</a>
</div>
<form method="post" action="{{ $editing ? "/orders/" . $record->id . "/edit" : "/orders" }}" id="orderForm">@csrf
    <div class="row g-4 align-items-start">
        <div class="col-xl-8 d-flex flex-column gap-4">
            <div class="card p-4">
                <h2 class="section-title mb-3">1. Order information</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Customer *</label>
                        <select class="form-select" id="existingCustomer" name="customer_id">
                            <option value="">Choose an existing customer</option>@foreach($customersList as $c)
                            <option value="{{$c->id}}" @selected(old('customer_id', $selectedCustomer)==$c->id)>{{$c->code}} · {{$c->name}}</option>@endforeach
                        </select>@unless($editing)
                        <details class="quick-customer mt-3" id="quickCustomer" @if(old('new_customer.name'))open @endif>
                            <summary><i class="bi bi-person-plus me-1"></i>Customer not listed? Add them here</summary>
                            <div class="row g-2 mt-2">
                                <div class="col-md-6">
                                    <label class="form-label">Customer name *</label>
                                    <input class="form-control" id="quickCustomerName" name="new_customer[name]" value="{{old('new_customer.name')}}" maxlength="160">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input class="form-control" name="new_customer[phone]" value="{{old('new_customer.phone')}}" maxlength="60">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Business name</label>
                                    <input class="form-control" name="new_customer[business_name]" value="{{old('new_customer.business_name')}}" maxlength="160">
                                </div>
                            </div>
                        </details>@endunless @if(!$customersList->count() && !$editing)<small class="text-secondary d-block mt-2">No customers yet? Add the customer details above, then save this order.</small>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Expected completion / delivery</label>
                        <input class="form-control" type="date" name="expected_at" value="{{old('expected_at', $editing && $record->expected_at ? \Carbon\Carbon::parse($record->expected_at)->format('Y-m-d') : '')}}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Order notes</label>
                        <textarea class="form-control" name="notes" rows="2">{{old('notes', $editing ? $record->notes : '')}}</textarea>
                    </div>
                    @foreach($orderFields as $field)
                        @php($savedOrderFields = $editing ? (json_decode($record->custom_fields ?? '[]', true) ?: []) : [])
                        <div class="{{ $field->column_width === 'half' ? 'col-md-6' : ($field->column_width === 'third' ? 'col-md-4' : 'col-12') }}">
                            <label class="form-label">{{ $field->label }}{{ $field->required ? ' *' : '' }} @if($field->label_alt)<span lang="ur" dir="rtl">{{ $field->label_alt }}</span>@endif</label>
                            @include('orders.custom-field-input', ['field' => $field, 'name' => 'custom_fields['.$field->key.']', 'value' => old('custom_fields.'.$field->key, $savedOrderFields[$field->key] ?? $field->default_value)])
                            @if($field->help_text)<small class="text-secondary">{{ $field->help_text }}</small>@endif
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h2 class="section-title mb-0">2. Order items</h2>
                        <p class="section-sub mb-0">Enter specifications, quantity, and factory-approved unit price for each item.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addItem"><i class="bi bi-plus-lg"></i>Add item</button>
                </div>
                <div class="notice mb-3"><i class="bi bi-info-circle me-1"></i>Unit prices are manually entered and require factory approval.</div>
                <div id="orderItems" class="d-flex flex-column gap-3"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card p-4 sticky-top" style="top:92px">
                <h2 class="section-title mb-3">3. Order summary</h2>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary">Items total</span><strong class="tabular-nums" id="totalLabel">PKR 0.00</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary">Initial payment</span><strong class="tabular-nums" id="paymentSummaryLabel">PKR 0.00</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="fw-semibold">Remaining amount</span><strong class="tabular-nums" id="balanceLabel">PKR 0.00</strong></div>
                <div class="text-danger small mt-2 d-none" id="balanceError">Initial payment cannot exceed the items total.</div>

                <h2 class="section-title mt-4 mb-3">4. Payment plan</h2>
                <div class="mb-3"><label class="form-label">Payment type</label><select class="form-select" name="payment_type" id="paymentType"><option value="full">Full payment</option><option value="installments">Installments</option></select></div>
                <div class="mb-3 d-none" id="installmentPlanWrap"><label class="form-label">Installment plan</label><select class="form-select" name="installment_plan_id" id="installmentPlan"><option value="">Choose a plan</option>@foreach($installmentPlans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }} · {{ $plan->duration }} payments · {{ number_format((float)$plan->additional_charge_percent, 2) }}% charge</option>@endforeach</select></div>
                <div class="small text-secondary mb-3 d-none" id="installmentPreview" aria-live="polite"></div>
                <h2 class="section-title mt-4 mb-3">5. Initial payment</h2>
                <div class="mb-3">
                    <label class="form-label">Payment amount</label>
                    <input class="form-control" type="number" name="initial_payment" id="initialPayment" min="0" step=".01" value="{{old('initial_payment',0)}}"><small class="text-secondary">Must not exceed the order total.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Payment method</label>
                    <select class="form-select" name="payment_method" id="paymentMethod">
                        <option value="Cash">Cash</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="mb-3 d-none" id="paymentRefWrapper">
                    <label class="form-label" id="paymentRefLabel">Reference number</label>
                    <input class="form-control" type="text" name="payment_reference" id="paymentReference" maxlength="120" placeholder="Enter transaction or cheque reference">
                </div>

                <h2 class="section-title mt-4 mb-2">5. Form actions</h2>
                <button class="btn btn-primary w-100" id="saveOrderBtn"><i class="bi bi-check2"></i>Save order</button>
                <p class="text-secondary small mt-3 mb-0">Saving creates the order, item lines, initial payment, and status history in one transaction.</p>
            </div>
        </div>
    </div>
</form>
<script>
(() => {
 const type=document.getElementById('paymentType'),wrap=document.getElementById('installmentPlanWrap'),plan=document.getElementById('installmentPlan'),preview=document.getElementById('installmentPreview'),total=document.getElementById('totalLabel'),payment=document.getElementById('initialPayment');
 if(!type)return;
 const refresh=async()=>{const installments=type.value==='installments';wrap.classList.toggle('d-none',!installments);plan.required=installments;preview.classList.toggle('d-none',!installments);if(!installments||!plan.value){preview.textContent='';return;}const amount=(total.textContent.match(/[\d,.]+/)||['0'])[0].replaceAll(',','');const query=new URLSearchParams({total:amount,plan_id:plan.value,order_date:new Date().toISOString().slice(0,10)});const response=await fetch('{{ route('installments.preview') }}?'+query,{headers:{Accept:'application/json'}});if(!response.ok){preview.textContent='Could not calculate this schedule.';return;}const data=await response.json();payment.value=data.down_payment;preview.textContent=`Total with charge: ${data.total_payable}. Down payment: ${data.down_payment}. ${data.schedule.length-1} scheduled payments.`;};
 type.addEventListener('change',refresh);plan.addEventListener('change',refresh);new MutationObserver(refresh).observe(total,{childList:true,characterData:true,subtree:true});
})();
</script>

<template id="orderItemTemplate">
    <div class="rounded-4 p-3 order-item-row" style="background:#F8F9FA;border:1px solid #E9ECEF" data-index="__INDEX__">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <strong class="item-heading">Item #__NUM__</strong>
            <button type="button" class="btn btn-sm btn-outline-danger remove-item"><i class="bi bi-trash me-1"></i>Remove</button>
        </div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">Find an existing product (optional)</label>
                <div class="position-relative">
                    <input class="form-control item-product-search" type="search" placeholder="Search by product name or code" autocomplete="off">
                    <div class="list-group position-absolute w-100 shadow-sm mt-1 d-none item-product-results" style="z-index:1050;max-height:240px;overflow-y:auto"></div>
                </div>
                <div class="d-none border rounded-3 p-2 bg-light mt-2 item-product-selection">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold item-selected-product"></span>
                        <button type="button" class="btn btn-sm btn-outline-secondary item-use-custom">Use custom item</button>
                    </div>
                </div>
                <small class="form-text">Choose a catalog product or enter a custom item name below.</small>
            </div>
            <div class="col-md-6">
                <label class="form-label">Product / item name *</label>
                <input class="form-control item-name" type="text" name="items[__INDEX__][product_type]" maxlength="120" placeholder="Enter any product or service">
                <input class="item-product-id" type="hidden" name="items[__INDEX__][product_id]">
                <div class="invalid-feedback">Enter an item name.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Unit</label>
                <select class="form-select item-unit" name="items[__INDEX__][unit]">
                    <option value="ft">ft</option>
                    <option value="in">in</option>
                    <option value="mm">mm</option>
                    <option value="cm">cm</option>
                    <option value="m">m</option>
                    <option value="pcs">pcs</option>
                </select>
            </div>
            <div class="col-sm-4 spec-field" data-spec="length">
                <label class="form-label">Length</label>
                <input class="form-control item-length" type="number" step="0.01" min="0" name="items[__INDEX__][length]" placeholder="0.00">
            </div>
            <div class="col-sm-4 spec-field" data-spec="width">
                <label class="form-label">Width</label>
                <input class="form-control item-width" type="number" step="0.01" min="0" name="items[__INDEX__][width]" placeholder="0.00">
            </div>
            <div class="col-sm-4 spec-field" data-spec="height">
                <label class="form-label">Height</label>
                <input class="form-control item-height" type="number" step="0.01" min="0" name="items[__INDEX__][height]" placeholder="0.00">
            </div>
            <div class="col-12 dimension-results">
                <div class="row g-2">
                    <div class="col-sm-6"><div class="form-control bg-light">Nali (نالی): <strong class="item-nali-result">—</strong></div></div>
                    <div class="col-sm-6"><div class="form-control bg-light">Kat (کاٹ): <strong class="item-kat-result">—</strong></div></div>
                </div>
                <small class="text-secondary item-formula-status"></small>
                <small class="text-danger d-none item-formula-error"></small>
            </div>
            <div class="col-sm-4">
                <label class="form-label">Quantity *</label>
                <input class="form-control item-qty" type="number" step="1" min="1" name="items[__INDEX__][quantity]" value="1">
                <div class="invalid-feedback">Quantity must be greater than 0.</div>
            </div>
            <div class="col-sm-4">
                <label class="form-label">Approved unit price *</label>
                <input class="form-control item-price" type="number" step="0.01" min="0" name="items[__INDEX__][unit_price]" placeholder="0.00">
                <div class="invalid-feedback">Enter a valid unit price.</div>
            </div>
            <div class="col-sm-4">
                <label class="form-label">Line total</label>
                <div class="form-control bg-light fw-semibold item-line-total">PKR 0.00</div>
            </div>
            <div class="col-12">
                <label class="form-label">Item notes</label>
                <input class="form-control item-notes" type="text" name="items[__INDEX__][notes]" maxlength="255" placeholder="Optional item notes">
            </div>
            @foreach($itemFields as $field)
                <div class="{{ $field->column_width === 'half' ? 'col-md-6' : ($field->column_width === 'third' ? 'col-md-4' : 'col-12') }}">
                    <label class="form-label">{{ $field->label }}{{ $field->required ? ' *' : '' }} @if($field->label_alt)<span lang="ur" dir="rtl">{{ $field->label_alt }}</span>@endif</label>
                    @include('orders.custom-field-input', ['field' => $field, 'name' => 'items[__INDEX__][custom_fields]['.$field->key.']', 'value' => $field->default_value])
                    @if($field->help_text)<small class="text-secondary">{{ $field->help_text }}</small>@endif
                </div>
            @endforeach
        </div>
    </div>
</template>

<script>
(function () {
    const form = document.getElementById('orderForm');
    const itemsEl = document.getElementById('orderItems');
    const tpl = document.getElementById('orderItemTemplate');
    const addBtn = document.getElementById('addItem');
    const customerSelect = document.getElementById('existingCustomer');
    const quickCustomerName = document.getElementById('quickCustomerName');
    const paymentInput = document.getElementById('initialPayment');
    const paymentMethod = document.getElementById('paymentMethod');
    const paymentRefWrapper = document.getElementById('paymentRefWrapper');
    const paymentRefLabel = document.getElementById('paymentRefLabel');
    const paymentRefInput = document.getElementById('paymentReference');
    const totalLabel = document.getElementById('totalLabel');
    const paymentSummaryLabel = document.getElementById('paymentSummaryLabel');
    const balanceLabel = document.getElementById('balanceLabel');
    const balanceError = document.getElementById('balanceError');

    const initialItems = @json($editItems ?? []);
    const dimensionFormulas = @json(($dimensionFormulas ?? collect())->mapWithKeys(fn($f, $kind) => [$kind => ['name'=>$f->name, 'expression'=>$f->expression]])->all());
    let itemCounter = 0;

    function fmt(val) {
        const n = Number.isFinite(val) ? val : 0;
        return 'PKR ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function updateItemNumbers() {
        const rows = itemsEl.querySelectorAll('.order-item-row');
        rows.forEach((row, i) => {
            row.querySelector('.item-heading').textContent = 'Item #' + (i + 1);
            const removeBtn = row.querySelector('.remove-item');
            removeBtn.disabled = rows.length <= 1;
        });
    }

    function recalc() {
        let itemsTotal = 0;
        itemsEl.querySelectorAll('.order-item-row').forEach((row) => {
            calculateDimensions(row);
            const qty = Math.max(0, parseFloat(row.querySelector('.item-qty').value) || 0);
            const price = Math.max(0, parseFloat(row.querySelector('.item-price').value) || 0);
            const lineTotal = qty * price;
            itemsTotal += lineTotal;
            row.querySelector('.item-line-total').textContent = fmt(lineTotal);
        });

        const payment = Math.max(0, parseFloat(paymentInput.value) || 0);
        const exceeds = payment > itemsTotal + 0.0001;
        const remaining = itemsTotal - payment;

        totalLabel.textContent = fmt(itemsTotal);
        paymentSummaryLabel.textContent = fmt(payment);
        balanceLabel.textContent = fmt(exceeds ? 0 : remaining);
        balanceError.classList.toggle('d-none', !exceeds);
        paymentInput.classList.toggle('is-invalid', exceeds);
    }

    function calculateDimensions(row) {
        const dims = {Length: row.querySelector('.item-length').value, Width: row.querySelector('.item-width').value, Height: row.querySelector('.item-height').value};
        const error = row.querySelector('.item-formula-error'); error.classList.add('d-none');
        const status = row.querySelector('.item-formula-status');
        const inactive = ['nali', 'kat'].filter(kind => !dimensionFormulas[kind]);
        status.textContent = inactive.length ? inactive.map(kind => kind === 'nali' ? 'Nali' : 'Kat').join(' and ') + ' formula not active. Ask an Administrator / Owner to configure and activate it in Settings.' : '';
        for (const kind of ['nali', 'kat']) {
            const out = row.querySelector('.item-' + kind + '-result');
            const formula = dimensionFormulas[kind];
            if (!formula) { out.textContent = 'Inactive'; continue; }
            if (!dims.Length || !dims.Width || !dims.Height) { out.textContent = 'Enter all dimensions'; continue; }
            try { out.textContent = evaluateFormula(formula.expression, dims).toLocaleString('en-US', {maximumFractionDigits:6}); }
            catch (e) { out.textContent = '—'; error.textContent = e.message; error.classList.remove('d-none'); }
        }
    }

    function evaluateFormula(s, d) {
        const tokens = s.match(/Length|Width|Height|(?:\d+(?:\.\d*)?|\.\d+)|[()+\-*\/]/gi) || [];
        if (s.replace(/Length|Width|Height|(?:\d+(?:\.\d*)?|\.\d+)|[()+\-*\/]/gi, '').trim() || !tokens.length) throw Error('Invalid formula.');
        let i=0;
        const factor=()=>{if(i>=tokens.length)throw Error('Formula is incomplete.');const x=tokens[i++];if(x==='+')return factor();if(x==='-')return-factor();if(x==='('){const v=expr();if(tokens[i++]!==')')throw Error('Check formula parentheses.');return v;}if(/^[\d.]+$/.test(x))return Number(x);const v=d[x[0].toUpperCase()+x.slice(1).toLowerCase()];if(v===undefined||v==='')throw Error('Enter all dimensions.');return Number(v);};
        const term=()=>{let v=factor();while(tokens[i]==='*'||tokens[i]==='/'){const o=tokens[i++],r=factor();if(o==='/'&&r===0)throw Error('Formula divides by zero.');v=o==='*'?v*r:v/r;}return v;};
        const expr=()=>{let v=term();while(tokens[i]==='+'||tokens[i]==='-'){const o=tokens[i++],r=term();v=o==='+'?v+r:v-r;}return v;};
        const value=expr();if(i!==tokens.length||!Number.isFinite(value))throw Error('Invalid formula.');return value;
    }

    function togglePaymentRef() {
        const method = paymentMethod.value;
        const show = method === 'Bank Transfer' || method === 'Cheque';
        paymentRefWrapper.classList.toggle('d-none', !show);
        paymentRefLabel.textContent = method === 'Cheque' ? 'Cheque number' : 'Transaction / reference number';
        if (!show) {
            paymentRefInput.value = '';
            paymentRefInput.classList.remove('is-invalid');
        }
    }

    function selectProduct(row, product) {
        row.querySelector('.item-product-id').value = product.id;
        row.querySelector('.item-name').value = product.name;
        row.querySelector('.item-selected-product').textContent =
            (product.product_code ? product.product_code + ' · ' : '') + product.name;
        row.querySelector('.item-product-selection').classList.remove('d-none');
        row.querySelector('.item-product-results').classList.add('d-none');
        row.querySelector('.item-product-search').value = '';
        row.querySelector('.item-name').classList.remove('is-invalid');
    }

    function wireProductSearch(row) {
        const searchInput = row.querySelector('.item-product-search');
        const results = row.querySelector('.item-product-results');
        const selection = row.querySelector('.item-product-selection');
        let timer;
        let requestNumber = 0;

        async function searchProducts(term) {
            const currentRequest = ++requestNumber;
            results.innerHTML = '<div class="loading-skeleton" aria-hidden="true"><span class="loading-skeleton-line"></span><span class="loading-skeleton-line"></span><span class="loading-skeleton-line"></span></div>';
            results.classList.remove('d-none');
            try {
                const response = await fetch('/products/search?q=' + encodeURIComponent(term), {
                    headers: { Accept: 'application/json' }
                });
                if (!response.ok) {
                    throw new Error('Product search failed.');
                }

                const products = await response.json();
                if (currentRequest !== requestNumber) return;
                results.replaceChildren();

                if (!products.length) {
                    const empty = document.createElement('div');
                    empty.className = 'list-group-item text-secondary small';
                    empty.textContent = 'No active products found. You can enter a custom item name below.';
                    results.appendChild(empty);
                } else {
                    products.forEach((product) => {
                        const option = document.createElement('button');
                        option.type = 'button';
                        option.className = 'list-group-item list-group-item-action text-start';
                        option.textContent = [
                            product.product_code,
                            product.name,
                            product.product_type,
                            product.paper_type,
                            product.paper_grade
                        ].filter(Boolean).join(' · ');
                        option.addEventListener('click', () => selectProduct(row, product));
                        results.appendChild(option);
                    });
                }
                results.classList.remove('d-none');
            } catch (error) {
                if (currentRequest !== requestNumber) return;
                results.replaceChildren();
                const failure = document.createElement('div');
                failure.className = 'list-group-item text-danger small';
                failure.textContent = 'Could not load products. You can still enter a custom item name.';
                results.appendChild(failure);
                results.classList.remove('d-none');
            }
        }

        searchInput.addEventListener('focus', () => searchProducts(searchInput.value));
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => searchProducts(searchInput.value), 180);
        });
        row.querySelector('.item-name').addEventListener('input', () => {
            row.querySelector('.item-product-id').value = '';
            selection.classList.add('d-none');
        });
        row.querySelector('.item-use-custom').addEventListener('click', () => {
            row.querySelector('.item-product-id').value = '';
            selection.classList.add('d-none');
            row.querySelector('.item-name').focus();
        });
        document.addEventListener('click', (event) => {
            if (!row.contains(event.target)) results.classList.add('d-none');
        });
    }

    function addItem(initialItem) {
        const idx = itemCounter++;
        const num = itemsEl.children.length + 1;
        const html = tpl.innerHTML.replaceAll('__INDEX__', idx).replaceAll('__NUM__', num);
        const div = document.createElement('div');
        div.innerHTML = html.trim();
        const row = div.firstElementChild;
        wireProductSearch(row);

        row.querySelector('.item-unit').addEventListener('change', () => {
            row.dataset.unitSet = '1';
        });
        row.querySelector('.item-price').addEventListener('input', () => {
            row.dataset.priceSet = '1';
            recalc();
        });
        row.querySelector('.item-qty').addEventListener('input', recalc);
        row.querySelectorAll('.item-length,.item-width,.item-height').forEach(input => input.addEventListener('input', recalc));
        row.querySelector('.remove-item').addEventListener('click', () => {
            if (itemsEl.querySelectorAll('.order-item-row').length <= 1) return;
            row.remove();
            updateItemNumbers();
            recalc();
        });

        itemsEl.appendChild(row);
        if (initialItem) {
            row.querySelector('.item-name').value = initialItem.product_name || initialItem.product_type || '';
            row.querySelector('.item-unit').value = initialItem.unit || 'ft';
            row.querySelector('.item-length').value = initialItem.length ?? '';
            row.querySelector('.item-width').value = initialItem.width ?? '';
            row.querySelector('.item-height').value = initialItem.height ?? '';
            row.querySelector('.item-qty').value = initialItem.quantity ?? 1;
            row.querySelector('.item-price').value = initialItem.unit_price ?? '';
            row.querySelector('.item-notes').value = initialItem.notes || '';
            if (initialItem.product_id) {
                selectProduct(row, {
                    id: initialItem.product_id,
                    product_code: initialItem.product_code,
                    name: initialItem.product_name || initialItem.product_type
                });
            }
        }
        updateItemNumbers();
        recalc();
    }

    addBtn.addEventListener('click', addItem);
    paymentInput.addEventListener('input', recalc);
    paymentMethod.addEventListener('change', togglePaymentRef);

    form.addEventListener('submit', (e) => {
        let ok = true;

        const hasCustomer = Boolean(customerSelect && customerSelect.value) || Boolean(quickCustomerName && quickCustomerName.value.trim());
        if (!hasCustomer) {
            ok = false;
            customerSelect.classList.add('is-invalid');
        } else {
            customerSelect.classList.remove('is-invalid');
        }

        itemsEl.querySelectorAll('.order-item-row').forEach((row) => {
            const name = row.querySelector('.item-name');
            const productId = row.querySelector('.item-product-id');
            const qty = row.querySelector('.item-qty');
            const price = row.querySelector('.item-price');

            if (!productId.value && !name.value.trim()) {
                ok = false;
                name.classList.add('is-invalid');
            } else {
                name.classList.remove('is-invalid');
            }

            if (!(Number.isInteger(Number(qty.value)) && Number(qty.value) > 0)) {
                ok = false;
                qty.classList.add('is-invalid');
            } else {
                qty.classList.remove('is-invalid');
            }

            if (price.value === '' || parseFloat(price.value) < 0 || Number.isNaN(parseFloat(price.value))) {
                ok = false;
                price.classList.add('is-invalid');
            } else {
                price.classList.remove('is-invalid');
            }
        });

        let itemsTotal = 0;
        itemsEl.querySelectorAll('.order-item-row').forEach((row) => {
            itemsTotal += (Math.max(0, parseFloat(row.querySelector('.item-qty').value) || 0)) * (Math.max(0, parseFloat(row.querySelector('.item-price').value) || 0));
        });
        const payment = Math.max(0, parseFloat(paymentInput.value) || 0);
        if (payment > itemsTotal + 0.0001) {
            ok = false;
            paymentInput.classList.add('is-invalid');
            balanceError.classList.remove('d-none');
        }

        const method = paymentMethod.value;
        if ((method === 'Bank Transfer' || method === 'Cheque') && !paymentRefInput.value.trim()) {
            ok = false;
            paymentRefInput.classList.add('is-invalid');
        } else {
            paymentRefInput.classList.remove('is-invalid');
        }

        if (!ok) {
            e.preventDefault();
            const firstErr = form.querySelector('.is-invalid');
            if (firstErr) firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    if (initialItems.length) {
        initialItems.forEach(addItem);
    } else {
        addItem();
    }
    togglePaymentRef();
    recalc();
})();
</script>
