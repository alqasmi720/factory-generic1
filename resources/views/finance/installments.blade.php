<div class="heading">
    <div><h1>Installments</h1><p>Review upcoming payments and manage installment plans.</p></div>
    @if(auth()->user()->role === 'Administrator / Owner')
        <a class="btn btn-primary" href="/?page_name=settings#installment-plans">Manage plans</a>
    @endif
</div>
<div class="row g-3 mb-4">
    <div class="col-md-4"><x-soft.kpi label="Due in the next 30 days" :value="$dueSoon->count()" icon="bi-calendar-event" gradient="info" /></div>
    <div class="col-md-4"><x-soft.kpi label="Overdue installments" :value="$overdueCount" icon="bi-exclamation-circle" gradient="amber" /></div>
    <div class="col-md-4"><x-soft.kpi label="Active plans" :value="$plans->where('active', true)->count()" icon="bi-list-check" gradient="emerald" /></div>
</div>
<div class="card"><div class="card-head"><h2 class="section-title">Upcoming installments</h2></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>Customer</th><th>Order</th><th>Due date</th><th class="text-end">Amount</th></tr></thead><tbody>
        @forelse($dueSoon as $row)<tr><td>{{ $row->customer }}</td><td><a href="/?page_name=order&id={{ $row->order_id }}">{{ $row->number }}</a></td><td>{{ \Carbon\Carbon::parse($row->due_date)->format('d M Y') }}</td><td class="text-end">{{ number_format((float) $row->amount, 2) }}</td></tr>
        @empty<tr><td colspan="4" class="text-center text-secondary p-4">No installments due in the next 30 days.</td></tr>@endforelse
    </tbody></table></div>
</div>
