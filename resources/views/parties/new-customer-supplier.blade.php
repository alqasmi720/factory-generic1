@php($isCustomer=$page==='new-customer')
<div class="heading">
    <div>
        <h1>{{$record?'Edit':'New'}} {{$isCustomer?'Customer':'Supplier'}}</h1>
        <p>Maintain accurate contact details for factory records.</p>
    </div>
    <a href="/?page_name={{$isCustomer?'customers':'suppliers'}}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i>Back to list</a>
</div>
<div class="card p-4" style="max-width:900px">
    <form method="post" action="/parties/{{$isCustomer?'customer':'supplier'}}">@csrf
        @if($record)<input type="hidden" name="id" value="{{$record->id}}">@endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">{{$isCustomer?'Customer':'Supplier'}} name *</label>
                <input class="form-control" name="name" value="{{old('name',$record->name??'')}}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Business name</label>
                <input class="form-control" name="business_name" value="{{old('business_name',$record->business_name??'')}}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input class="form-control" name="phone" value="{{old('phone',$record->phone??'')}}">
            </div>
            <div class="col-12">
                <label class="form-label">Address</label>
                <textarea class="form-control" name="address" rows="2">{{old('address',$record->address??'')}}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Notes</label>
                <textarea class="form-control" name="notes" rows="2">{{old('notes',$record->notes??'')}}</textarea>
            </div>
            <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                <a href="/?page_name={{$isCustomer?'customers':'suppliers'}}" class="btn btn-outline-secondary">Cancel</a>
                <button class="btn btn-primary">Save {{$isCustomer?'Customer':'Supplier'}}</button>
            </div>
        </div>
    </form>
</div>
