<div class="heading">
    <div>
        <h1>CSV import & opening balances</h1>
        <p>Import contact records and initial receivable/payable balances. Existing transactions are not fabricated.</p>
    </div>
</div>

<div class="card p-4 mb-4">
    <form method="get" class="row g-3 align-items-end">
        <input type="hidden" name="page_name" value="imports">
        <div class="col-md-5 col-lg-4">
            <label class="form-label">Record type</label>
            <select class="form-select" name="type">
                <option value="customer" @selected($importType==='customer')>Customers</option>
                <option value="supplier" @selected($importType==='supplier')>Suppliers</option>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-secondary">Choose type</button>
        </div>
    </form>
    <hr class="my-4" style="border-color:#E9ECEF">
    <form method="post" action="/imports/{{$importType}}/preview" enctype="multipart/form-data">@csrf
        <div class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label">CSV file</label>
                <input class="form-control" type="file" name="file" accept=".csv,text/csv" required>
            </div>
            <div class="col-md-4">
                <button class="btn btn-primary w-100">Upload and preview</button>
            </div>
        </div>
        <small class="text-secondary d-block mt-2">Header format: <code>name,business_name,phone,address,notes,opening_balance</code>. Customer opening balance means amount owed to the factory; supplier opening balance means amount payable.</small>
    </form>
</div>

@if($importPreview)
<div class="card">
    <div class="card-head">
        <div>
            <h2 class="section-title">Import preview</h2>
            <p class="section-sub">{{count($importPreview['rows'])}} parsed rows · {{count($importPreview['errors'])}} errors</p>
        </div>
        <form method="post" action="/imports/{{$importType}}/commit">@csrf
            <button class="btn btn-primary" @disabled(count($importPreview['errors'])>0)>Commit valid rows</button>
        </form>
    </div>
    @if($importPreview['errors'])
        <div class="alert alert-danger mx-4">@foreach($importPreview['errors'] as $error)<div>{{$error}}</div>@endforeach</div>
    @endif
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>CSV row</th><th>Name</th><th>Business</th><th>Phone</th><th>Opening balance</th><th>Result</th></tr></thead>
            <tbody>
                @foreach($importPreview['rows'] as $row)
                    <tr>
                        <td>{{$row['line']}}</td>
                        <td><strong>{{$row['data']['name']}}</strong></td>
                        <td>{{$row['data']['business_name']??'—'}}</td>
                        <td>{{$row['data']['phone']??'—'}}</td>
                        <td>{{ $currencyCode }} {{number_format((float)($row['data']['opening_balance']??0),2)}}</td>
                        <td><span class="status {{$row['duplicate']?'Pending':'Delivered'}}">{{$row['duplicate']?'Duplicate: will skip':'Ready to import'}}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
