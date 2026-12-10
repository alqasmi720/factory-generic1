<div class="heading">
    <div>
        <h1>Daily expenses</h1>
        <p>Record and review what the factory spends.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-soft.kpi label="Today" value="{{ $currencyCode }} {{number_format($dailyExpenseTotal,2)}}" icon="bi-calendar-day" gradient="amber" />
    </div>
    <div class="col-md-3">
        <x-soft.kpi label="This week" value="{{ $currencyCode }} {{number_format($weeklyExpenseTotal,2)}}" icon="bi-calendar-week" gradient="info" />
    </div>
    <div class="col-md-3">
        <x-soft.kpi label="This month" value="{{ $currencyCode }} {{number_format($monthlyExpenseTotal,2)}}" icon="bi-calendar-month" gradient="indigo" />
    </div>
    <div class="col-md-3">
        <x-soft.kpi label="Selected period" value="{{ $currencyCode }} {{number_format($expenseTotal,2)}}" note="{{\Carbon\Carbon::parse($expenseStart)->format('d M Y')}} – {{\Carbon\Carbon::parse($expenseEnd)->format('d M Y')}}" icon="bi-wallet2" gradient="dark" />
    </div>
</div>

<div id="expenseEntry" class="card p-4 mb-4">
    <h2 class="section-title mb-3">Record an expense</h2>
    <form method="post" action="/expenses">@csrf
        <div class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label">Date *</label>
                <input class="form-control" type="date" name="spent_at" value="{{today()->toDateString()}}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">What was it for? *</label>
                <input class="form-control" name="description" required placeholder="e.g. Machine repair">
            </div>
            <div class="col-md-2">
                <label class="form-label">Category *</label>
                <input class="form-control" name="category" list="expenseCategories" required placeholder="Choose or type">
                <datalist id="expenseCategories">
                    @foreach($expenseCategories as $category)<option value="{{$category}}">@endforeach
                    <option value="Materials"><option value="Transport"><option value="Utilities"><option value="Repairs"><option value="Wages"><option value="Other">
                </datalist>
            </div>
            <div class="col-md-2">
                <label class="form-label">Amount ({{ $currencyCode }}) *</label>
                <input class="form-control" type="number" min=".01" step=".01" name="amount" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Notes</label>
                <input class="form-control" name="notes">
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary w-100">Save</button>
            </div>
        </div>
    </form>
</div>

<div class="card">
    <form method="get" class="filters row g-3 align-items-end">
        <input type="hidden" name="page_name" value="expenses">
        <div class="col-md-4 col-lg-3">
            <label class="form-label">Show expenses</label>
            <select class="form-select" name="period">
                <option value="daily" @selected($expensePeriod==='daily')>Today</option>
                <option value="weekly" @selected($expensePeriod==='weekly')>This week</option>
                <option value="monthly" @selected($expensePeriod==='monthly')>This month</option>
            </select>
        </div>
        <div class="col-md-4 col-lg-3">
            <label class="form-label">Category</label>
            <select class="form-select" name="category">
                <option value="">All categories</option>
                @foreach($expenseCategories as $category)
                    <option value="{{$category}}" @selected(request("category")===$category)>{{$category}}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-outline-secondary">View</button>
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Expense</th>
                    <th>Category</th>
                    <th>Notes</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($expenses as $expense)
                    <tr>
                        <td>{{\Carbon\Carbon::parse($expense->spent_at)->format('d M Y')}}</td>
                        <td>{{$expense->description}}</td>
                        <td><span class="pill">{{$expense->category}}</span></td>
                        <td class="text-secondary">{{$expense->notes?:'—'}}</td>
                        <td class="text-end"><strong>{{ $currencyCode }} {{number_format($expense->amount,2)}}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-soft.empty icon="bi-wallet2" title="No expenses recorded" message="No expenses in this period." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{$expenses->links()}}</div>
</div>
