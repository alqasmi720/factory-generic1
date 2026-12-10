<div class="heading">
    <div><h1>Installments</h1><p>Review upcoming payments and manage installment plans.</p></div>
    @if(auth()->user()->role === 'Administrator / Owner')
        <a class="btn btn-primary" href="/?page_name=settings#installment-plans">Manage plans</a>
    @endif
</div>
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach(['overview'=>'Overview','due'=>'Due','overdue'=>'Overdue','schedules'=>'All schedules','plans'=>'Plans'] as $view => $label)
        <a class="btn {{ $installmentView === $view ? 'btn-primary' : 'btn-outline-secondary' }}" href="/?page_name=installments&view={{ $view }}">{{ $label }}</a>
    @endforeach
</div>
@if($installmentView === 'overview')
<div class="row g-3 mb-4">
    <div class="col-md-3"><x-soft.kpi label="Due this week" :value="$dueThisWeek" icon="bi-calendar-week" gradient="info" /></div>
    <div class="col-md-3"><x-soft.kpi label="Due this month" :value="$dueThisMonth" icon="bi-calendar-month" gradient="emerald" /></div>
    <div class="col-md-3"><x-soft.kpi label="Overdue count" :value="$overdueCount" icon="bi-exclamation-circle" gradient="amber" /></div>
    <div class="col-md-3"><x-soft.kpi label="Collected this month" :value="$currencyCode.' '.number_format($collectedThisMonth,2)" icon="bi-cash-stack" gradient="indigo" /></div>
</div>
<div class="row g-3 mb-4">
    <div class="col-md-4"><x-soft.kpi label="Due in the next 30 days" :value="$dueSoon->count()" icon="bi-calendar-event" gradient="info" /></div>
    <div class="col-md-4"><x-soft.kpi label="Overdue installments" :value="$overdueCount" icon="bi-exclamation-circle" gradient="amber" /></div>
    <div class="col-md-4"><x-soft.kpi label="Active plans" :value="$plans->where('active', true)->count()" icon="bi-list-check" gradient="emerald" /></div>
</div>
<div class="card"><div class="card-head"><h2 class="section-title">Upcoming installments</h2></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>Customer</th><th>Order</th><th>Due date</th><th class="text-end">Amount</th></tr></thead><tbody>
        @forelse($dueSoon as $row)<tr><td>{{ $row->customer }}</td><td><a href="/?page_name=order&id={{ $row->order_id }}">{{ $row->order_number }}</a></td><td>{{ \Carbon\Carbon::parse($row->due_date)->format('d M Y') }}</td><td class="text-end">{{ number_format((float) $row->amount, 2) }}</td></tr>
        @empty<tr><td colspan="4" class="text-center text-secondary p-4">No installments due in the next 30 days.</td></tr>@endforelse
    </tbody></table></div>
</div>
@elseif($installmentView === 'due')
<div class="card p-4 mb-3">
    <form method="get" action="/" class="row g-3 align-items-end">
        <input type="hidden" name="page_name" value="installments"><input type="hidden" name="view" value="due">
        <div class="col-md-2"><label class="form-label">Period</label><select class="form-select" name="view_period"><option value="week" @selected(request('view_period')==='week')>This week</option><option value="month" @selected(request('view_period')==='month')>This month</option><option value="custom" @selected(request('view_period')==='custom')>Custom range</option></select></div>
        <div class="col-md-2"><label class="form-label">From</label><input class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
        <div class="col-md-2"><label class="form-label">To</label><input class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
        <div class="col-md-3"><label class="form-label">Customer</label><select class="form-select" name="customer_id"><option value="">All customers</option>@foreach($customersList as $customer)<option value="{{ $customer->id }}" @selected(request('customer_id')==$customer->id)>{{ $customer->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">All statuses</option>@foreach(['pending','partly','overdue','paid'] as $status)<option value="{{ $status }}" @selected(request('status')==$status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
        <div class="col-md-1"><button class="btn btn-primary w-100">Apply</button></div>
    </form>
</div>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Customer</th><th>Order</th><th>No.</th><th>Due date</th><th class="text-end">Amount</th><th class="text-end">Paid</th><th class="text-end">Remaining</th><th>Status</th></tr></thead><tbody>
@forelse($dueRows as $row)<tr><td>{{ $row->customer }}</td><td><a href="/?page_name=order&id={{ $row->order_id }}">{{ $row->order_number }}</a></td><td>{{ $row->type === 'down_payment' ? 'Down payment' : 'Installment '.$row->schedule_number }}</td><td>{{ \Carbon\Carbon::parse($row->due_date)->format('d M Y') }}</td><td class="text-end">{{ number_format((float)$row->amount,2) }}</td><td class="text-end">{{ number_format((float)$row->paid,2) }}</td><td class="text-end">{{ number_format((float)$row->remaining,2) }}</td><td>{{ ucfirst($row->status) }}</td></tr>@empty<tr><td colspan="8" class="text-center p-4 text-secondary">No due installments match this filter.</td></tr>@endforelse
</tbody></table></div></div>
@elseif($installmentView === 'overdue')
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Customer</th><th>Order</th><th>No.</th><th>Due date</th><th>Days late</th><th class="text-end">Remaining</th><th></th></tr></thead><tbody>
@forelse($overdueRows as $row)<tr><td>{{ $row->customer }}</td><td><a href="/?page_name=order&id={{ $row->order_id }}">{{ $row->order_number }}</a></td><td>{{ $row->type === 'down_payment' ? 'Down payment' : 'Installment '.$row->schedule_number }}</td><td>{{ \Carbon\Carbon::parse($row->due_date)->format('d M Y') }}</td><td>{{ \Carbon\Carbon::parse($row->due_date)->diffInDays(today()) }}</td><td class="text-end">{{ number_format((float)$row->remaining,2) }}</td><td><a class="btn btn-sm btn-outline-primary" href="/?page_name=order&id={{ $row->order_id }}">Record payment</a></td></tr>@empty<tr><td colspan="7" class="text-center p-4 text-secondary">No overdue installments.</td></tr>@endforelse
</tbody></table></div></div>
@elseif($installmentView === 'schedules')
<div class="card p-4 mb-3"><form method="get" action="/" class="row g-3"><input type="hidden" name="page_name" value="installments"><input type="hidden" name="view" value="schedules"><div class="col-md-4"><input class="form-control" name="search" value="{{ $scheduleSearch }}" placeholder="Search customer or order"></div><div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option>@foreach(['pending','partly paid','overdue','paid'] as $status)<option value="{{ $status }}" @selected(request('status')==$status)>{{ ucfirst($status) }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn btn-primary">Search</button></div></form></div>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Customer</th><th>Order</th><th>Plan</th><th class="text-end">Total payable</th><th class="text-end">Paid</th><th class="text-end">Remaining</th><th>Next due</th><th>Status</th></tr></thead><tbody>
@forelse($scheduleOrders as $row)<tr><td>{{ $row->customer }}</td><td><a href="/?page_name=order&id={{ $row->order_id }}">{{ $row->number }}</a></td><td>{{ $row->plan ?: '—' }}</td><td class="text-end">{{ number_format((float)$row->total,2) }}</td><td class="text-end">{{ number_format((float)$row->paid,2) }}</td><td class="text-end">{{ number_format((float)$row->remaining,2) }}</td><td>{{ $row->next_due ? \Carbon\Carbon::parse($row->next_due)->format('d M Y') : '—' }}</td><td>{{ ucfirst($row->status) }}</td></tr>@empty<tr><td colspan="8" class="text-center p-4 text-secondary">No installment schedules.</td></tr>@endforelse
</tbody></table></div></div>
@elseif($installmentView === 'plans')
<div class="card p-4"><div class="d-flex justify-content-between mb-3"><h2 class="section-title mb-0">Installment plans</h2><a class="btn btn-primary" href="/?page_name=settings#installment-plans">Manage plans</a></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Duration</th><th>Charge</th><th>Down payment</th><th>Frequency</th><th>Status</th></tr></thead><tbody>@forelse($plans as $plan)<tr><td>{{ $plan->name }}</td><td>{{ $plan->duration }}</td><td>{{ $plan->additional_charge_percent }}%</td><td>{{ $plan->down_payment_percent }}%</td><td>{{ $plan->frequency === 'days' ? 'Every '.$plan->interval_days.' days' : ucfirst($plan->frequency) }}</td><td>{{ $plan->active ? 'Active' : 'Inactive' }}</td></tr>@empty<tr><td colspan="6" class="text-center p-4 text-secondary">No plans.</td></tr>@endforelse</tbody></table></div></div>
@endif
