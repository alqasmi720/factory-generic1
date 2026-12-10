<div class="heading"><div><h1>{{ $editing ? 'Edit order' : 'Create an order' }}</h1><p>Enter the customer, items, and payment details.</p></div><a class="btn btn-outline-secondary" href="/?page_name=orders">Back to orders</a></div>
<form method="post" action="{{ $editing ? '/orders/'.$record->id.'/edit' : '/orders' }}" id="orderForm">@csrf
    <div class="row g-4 align-items-start"><div class="col-xl-8 d-flex flex-column gap-4">
        <div class="card p-4"><h2 class="section-title mb-3">Order information</h2><div class="row g-3">
            <div class="col-md-6"><label class="form-label">Customer *</label><select class="form-select" name="customer_id" id="customerSelect" required><option value="">Choose a customer</option>@foreach($customersList as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id', $selectedCustomer) == $customer->id)>{{ $customer->name }}</option>@endforeach</select>
                @unless($editing)<details class="quick-customer mt-3" id="quickCustomer"><summary>Add a new customer</summary><div class="mt-2"><label class="form-label">Customer name *</label><input class="form-control" id="quickCustomerName" name="new_customer[name]" maxlength="160"><label class="form-label mt-2">Business name</label><input class="form-control" name="new_customer[business_name]" maxlength="160"><label class="form-label mt-2">Phone</label><input class="form-control" name="new_customer[phone]" maxlength="60"></div></details>@endunless
            </div>
            <div class="col-md-6"><label class="form-label">Order date *</label><input class="form-control" type="date" name="ordered_at" value="{{ old('ordered_at', $editing ? \Carbon\Carbon::parse($record->ordered_at)->format('Y-m-d') : now()->format('Y-m-d')) }}" required></div>
            @foreach($orderFields as $field)<div class="{{ $field->column_width === 'half' ? 'col-md-6' : ($field->column_width === 'third' ? 'col-md-4' : 'col-12') }}"><label class="form-label">{{ $field->label }}{{ $field->required ? ' *' : '' }} @if($field->label_alt)<span dir="rtl" lang="ur">{{ $field->label_alt }}</span>@endif</label>@include('orders.custom-field-input', ['field' => $field, 'name' => 'custom_fields['.$field->key.']', 'value' => old('custom_fields.'.$field->key, $editing ? ((json_decode($record->custom_fields ?: '[]', true) ?: [])[$field->key] ?? $field->default_value) : $field->default_value)])@if($field->help_text)<small class="text-secondary">{{ $field->help_text }}</small>@endif</div>@endforeach
        </div></div>

        <div class="card p-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="section-title mb-0">Items</h2><p class="section-sub mb-0">Line total is quantity multiplied by rate.</p></div><button type="button" class="btn btn-outline-primary" id="addOrderItem">Add item</button></div><div id="orderItems" class="d-flex flex-column gap-3"></div></div>
    </div>
    <div class="col-xl-4"><div class="card p-4 sticky-top" style="top:92px"><h2 class="section-title mb-3">Payment</h2>
        <label class="form-label">Payment type</label><select class="form-select mb-3" name="payment_type" id="paymentType"><option value="full">Full payment</option><option value="installments">Installments</option></select>
        <div class="mb-3 d-none" id="installmentPlanWrap"><label class="form-label">Installment plan</label><select class="form-select" name="installment_plan_id" id="installmentPlan"><option value="">Choose a plan</option>@foreach($installmentPlans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }} · {{ $plan->duration }} payments</option>@endforeach</select></div>
        <div class="small text-secondary mb-3 d-none" id="installmentPreview" aria-live="polite"></div>
        <div class="d-flex justify-content-between border-bottom py-2"><span>Order total</span><strong id="orderTotal">0.00</strong></div>
        <div class="mb-3 mt-3"><label class="form-label">Payment received now</label><input class="form-control" type="number" min="0" step="0.01" name="initial_payment" id="initialPayment" value="{{ old('initial_payment', 0) }}"></div>
        <div class="mb-3"><label class="form-label">Payment method</label><select class="form-select" name="payment_method"><option>Cash</option><option>Bank Transfer</option><option>Cheque</option><option>Other</option></select></div>
        <label class="form-label">Reference</label><input class="form-control mb-3" name="payment_reference" maxlength="120">
        <button class="btn btn-primary w-100" type="submit">{{ $editing ? 'Save changes' : 'Save order' }}</button>
    </div></div></div>
</form>

<template id="orderItemTemplate"><div class="border rounded-3 p-3 order-item-row"><div class="d-flex justify-content-between mb-3"><strong class="item-number"></strong><button type="button" class="btn btn-sm btn-outline-danger remove-item">Remove</button></div><div class="row g-3">
    <div class="col-12"><label class="form-label">Item *</label><input class="form-control" data-core="description" required maxlength="255"></div>
    <div class="col-md-4"><label class="form-label">Quantity *</label><input class="form-control" type="number" min="1" step="1" data-core="quantity" required></div>
    <div class="col-md-4"><label class="form-label">Rate *</label><input class="form-control" type="number" min="0" step="0.01" data-core="unit_price" required></div>
    <div class="col-md-4"><label class="form-label">Line total</label><div class="form-control bg-light line-total">0.00</div></div>
    @foreach($itemFields as $field)<div class="{{ $field->column_width === 'half' ? 'col-md-6' : ($field->column_width === 'third' ? 'col-md-4' : 'col-12') }}"><label class="form-label">{{ $field->label }}{{ $field->required ? ' *' : '' }} @if($field->label_alt)<span dir="rtl" lang="ur">{{ $field->label_alt }}</span>@endif</label>@include('orders.custom-field-input', ['field' => $field, 'name' => 'items[__INDEX__][custom_fields]['.$field->key.']', 'value' => $field->default_value])@if($field->help_text)<small class="text-secondary">{{ $field->help_text }}</small>@endif</div>@endforeach
</div></div></template>
<script>
(() => {
 const list=document.getElementById('orderItems'),tpl=document.getElementById('orderItemTemplate'),total=document.getElementById('orderTotal'),pay=document.getElementById('initialPayment'),form=document.getElementById('orderForm'); let index=0;
 const calculate=()=>{let sum=0;list.querySelectorAll('.order-item-row').forEach(row=>{const qty=Number(row.querySelector('[data-core="quantity"]').value||0),rate=Number(row.querySelector('[data-core="unit_price"]').value||0),line=Math.round(qty*rate*100)/100;row.querySelector('.line-total').textContent=line.toFixed(2);sum+=line});total.dataset.value=sum.toFixed(2);total.textContent=sum.toFixed(2);if(document.getElementById('paymentType').value==='full'){} };
 const add=(item={})=>{let html=tpl.innerHTML.replaceAll('__INDEX__',index++),box=document.createElement('div');box.innerHTML=html;const row=box.firstElementChild;row.querySelector('.item-number').textContent='Item '+list.children.length+1;for(const el of row.querySelectorAll('[data-core]')){const key=el.dataset.core;el.name=`items[${index-1}][${key}]`;el.value=item[key]??(key==='quantity'?1:'');el.addEventListener('input',calculate)}row.querySelector('.remove-item').addEventListener('click',()=>{row.remove();calculate()});list.appendChild(row);calculate()};
 document.getElementById('addOrderItem').addEventListener('click',()=>add());
 const existing=@json($editing ? $editItems : []);if(existing.length){existing.forEach(row=>add(row))}else add();
 const type=document.getElementById('paymentType'),wrap=document.getElementById('installmentPlanWrap'),plan=document.getElementById('installmentPlan'),preview=document.getElementById('installmentPreview');
 const refresh=async()=>{const installments=type.value==='installments';wrap.classList.toggle('d-none',!installments);preview.classList.toggle('d-none',!installments);plan.required=installments;if(!installments||!plan.value)return;const query=new URLSearchParams({total:total.dataset.value||'0',plan_id:plan.value,order_date:document.querySelector('[name="ordered_at"]').value});const response=await fetch('{{ route('installments.preview') }}?'+query,{headers:{Accept:'application/json'}});if(!response.ok){preview.textContent='Unable to calculate schedule.';return}const data=await response.json();pay.value=data.down_payment;preview.textContent=`Total payable ${data.total_payable}; down payment ${data.down_payment}; ${data.schedule.length-1} installments.`};
 type.addEventListener('change',refresh);plan.addEventListener('change',refresh);list.addEventListener('input',()=>{calculate();refresh()});
 form.addEventListener('submit',e=>{if(type.value==='full'&&Number(pay.value||0)>Number(total.dataset.value||0)){e.preventDefault();alert('Payment cannot be more than the order total.')}});
})();
</script>
