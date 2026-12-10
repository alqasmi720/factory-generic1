<div class="heading">
    <div>
        <h1>Allocate {{$allocationPayment->number}}</h1>
        <p class="tabular-nums">Payment total {{ $currencyCode }} {{number_format($allocationPayment->amount,2)}} · previously allocated {{ $currencyCode }} {{number_format($allocated,2)}} · remaining {{ $currencyCode }} {{number_format((float)$remainingAlloc,2)}}</p>
    </div>
    <a class="btn btn-outline-secondary" href="/?page_name=transactions"><i class="bi bi-arrow-left"></i>Back to transactions</a>
</div>
<div class="card p-4" style="max-width:960px">
    <form method="post" action="/payments/{{$allocationType}}/{{$allocationPayment->id}}/allocations">@csrf
        <div class="notice mb-3">Allocations are recorded against open orders or purchases. A payment cannot be allocated above the payment or document balance.</div>
        <div id="allocationRows"></div>
        <button type="button" id="addAllocation" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i>Add document</button>
        <div class="text-end mt-4">
            <button class="btn btn-primary">Save allocations</button>
        </div>
    </form>
</div>
<template id="allocationTemplate">
    <div class="row g-2 align-items-end mb-3 allocation-row">
        <div class="col-md-8">
            <label class="form-label">{{$allocationType==='customer'?'Order':'Purchase'}}</label>
            <select class="form-select" data-name="document_id" required>
                <option value="">Choose an open document</option>
                @foreach($allocationTargets as $target)
                    <option value="{{$target->id}}">{{$target->number}} · Total {{ $currencyCode }} {{number_format($target->total,2)}}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Amount allocated</label>
            <input class="form-control" type="number" min=".01" step=".01" data-name="amount" required>
        </div>
        <div class="col-md-1">
            <button class="btn btn-light text-danger remove-allocation w-100" type="button" aria-label="Remove allocation"><i class="bi bi-trash"></i></button>
        </div>
    </div>
</template>
