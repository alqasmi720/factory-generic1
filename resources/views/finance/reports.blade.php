<div class="heading">
    <div>
        <h1>Reports</h1>
        <p>Choose a report and period to view business totals.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.print', request()->query() + ['autoprint' => 1]) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Download PDF / Print</a>
        <span class="small text-secondary align-self-center">Choose “Save as PDF” as the printer.</span>
        <a class="btn btn-outline-primary" href="{{ route('reports.excel', request()->query()) }}"><i class="bi bi-file-earmark-spreadsheet"></i> Download Excel</a>
    </div>
</div>

<div class="card mb-4 report-filters-card">
    <form class="filters row g-3 align-items-end" method="get" action="/">
        <input type="hidden" name="page_name" value="reports">
        <div class="col-lg-3 col-md-6">
            <label class="form-label" for="reportType">Report</label>
            <select class="form-select" id="reportType" name="report_type">
                <option value="customers" @selected($reportFilters['report_type'] === 'customers')>Customers</option>
                <option value="suppliers" @selected($reportFilters['report_type'] === 'suppliers')>Suppliers</option>
                <option value="summary" @selected($reportFilters['report_type'] === 'summary')>Overall summary</option>
            </select>
        </div>
        <div class="col-lg-3 col-md-6 report-customer-filter">
            <label class="form-label" for="reportCustomer">Customer</label>
            <select class="form-select" id="reportCustomer" name="customer_id">
                <option value="">All customers</option>
                @foreach($reportCustomers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) $reportFilters['customer_id'] === (string) $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-3 col-md-6 report-supplier-filter">
            <label class="form-label" for="reportSupplier">Supplier</label>
            <select class="form-select" id="reportSupplier" name="supplier_id">
                <option value="">All suppliers</option>
                @foreach($reportSuppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected((string) $reportFilters['supplier_id'] === (string) $supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" id="reportPeriod" name="period" value="{{ $reportFilters['period'] }}">
        <input type="hidden" id="reportFrom" name="from" value="{{ $reportFilters['from'] }}">
        <input type="hidden" id="reportTo" name="to" value="{{ $reportFilters['to'] }}">
        <input type="hidden" name="show_items" value="0">
        <div class="col-lg-2 col-md-4 report-show-items-filter">
            <div class="form-check"><input class="form-check-input" type="checkbox" id="showItems" name="show_items" value="1" @checked($reportFilters['show_items'])><label class="form-check-label" for="showItems">Show items</label></div>
        </div>
        <div class="col-12">
            <label class="form-label d-block">Period</label>
            <div class="d-flex flex-wrap align-items-end gap-2">
                @foreach(['week' => 'This week', 'month' => 'This month', 'year' => 'This year'] as $preset => $label)
                    <button type="button" class="btn {{ $reportFilters['preset'] === $preset ? 'btn-primary' : 'btn-outline-secondary' }} period-preset" data-preset="{{ $preset }}">{{ $label }}</button>
                @endforeach
                <div class="d-flex flex-wrap gap-2 align-items-end ms-md-2">
                    <div><label class="form-label small mb-1" for="customFrom">From</label><input class="form-control" type="date" id="customFrom" value="{{ $reportFilters['from'] }}"></div>
                    <div><label class="form-label small mb-1" for="customTo">To</label><input class="form-control" type="date" id="customTo" value="{{ $reportFilters['to'] }}"></div>
                </div>
                <button class="btn btn-dark ms-md-auto" type="submit">Show</button>
            </div>
        </div>
    </form>
</div>

@if($reportFilters['report_type'] === 'summary')
    <div class="card report-summary">
        <div class="card-head"><div><h2 class="section-title">Overall summary</h2><p class="section-sub">{{ \Carbon\Carbon::parse($reportFilters['from'])->format('d M Y') }} – {{ \Carbon\Carbon::parse($reportFilters['to'])->format('d M Y') }}</p></div></div>
        <div class="table-wrap">
            <table class="table table-bordered align-middle mb-0 report-table">
                <thead><tr><th>What</th><th>Details</th><th class="text-end">Amount ({{ $currencyCode }})</th></tr></thead>
                <tbody>
                    <tr class="table-light"><th colspan="3">Sales</th></tr>
                    <tr><td>Total sales</td><td>Orders placed during this period.</td><td class="text-end" data-count-value="{{ $summary['sales_owed'] }}" data-count-final="{{ number_format($summary['sales_owed'], 2) }}">{{ number_format($summary['sales_owed'], 2) }}</td></tr>
                    <tr><td>Received</td><td>Payments linked to these orders, including payments made later.</td><td class="text-end" data-count-value="{{ $summary['sales_received'] }}" data-count-final="{{ number_format($summary['sales_received'], 2) }}">{{ number_format($summary['sales_received'], 2) }}</td></tr>
                    <tr class="fw-bold"><td>Still to receive</td><td>What remains unpaid on these orders.</td><td class="text-end" data-count-value="{{ $summary['sales_remaining'] }}" data-count-final="{{ number_format($summary['sales_remaining'], 2) }}">{{ number_format($summary['sales_remaining'], 2) }}</td></tr>
                    <tr><td>Old balance (from before this period)</td><td>What customers already owed before the start date.</td><td class="text-end" data-count-value="{{ $summary['customer_opening_balances'] }}" data-count-final="{{ number_format($summary['customer_opening_balances'], 2) }}">{{ number_format($summary['customer_opening_balances'], 2) }}</td></tr>

                    <tr class="table-light"><th colspan="3">Purchases</th></tr>
                    <tr><td>Total purchases</td><td>Purchases made during this period.</td><td class="text-end" data-count-value="{{ $summary['purchases_owed'] }}" data-count-final="{{ number_format($summary['purchases_owed'], 2) }}">{{ number_format($summary['purchases_owed'], 2) }}</td></tr>
                    <tr><td>Paid</td><td>Payments linked to these purchases, including payments made later.</td><td class="text-end" data-count-value="{{ $summary['purchases_paid'] }}" data-count-final="{{ number_format($summary['purchases_paid'], 2) }}">{{ number_format($summary['purchases_paid'], 2) }}</td></tr>
                    <tr class="fw-bold"><td>Still to pay</td><td>What remains unpaid on these purchases.</td><td class="text-end" data-count-value="{{ $summary['purchases_remaining'] }}" data-count-final="{{ number_format($summary['purchases_remaining'], 2) }}">{{ number_format($summary['purchases_remaining'], 2) }}</td></tr>
                    <tr><td>Old balance (from before this period)</td><td>What we already owed suppliers before the start date.</td><td class="text-end" data-count-value="{{ $summary['supplier_opening_balances'] }}" data-count-final="{{ number_format($summary['supplier_opening_balances'], 2) }}">{{ number_format($summary['supplier_opening_balances'], 2) }}</td></tr>
                    @if($summary['customer_advances'] > 0)
                    <tr><td>Unallocated advance payments</td><td>Customer payments not allocated to an order.</td><td class="text-end">{{ number_format($summary['customer_advances'], 2) }}</td></tr>
                    @endif
                    @if($summary['supplier_advances'] > 0)
                    <tr><td>Unallocated advance payments</td><td>Supplier payments not allocated to a purchase.</td><td class="text-end">{{ number_format($summary['supplier_advances'], 2) }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@elseif($reportFilters['report_type'] === 'customers')
    @include('finance.reports.customers')
@else
    @include('finance.reports.suppliers')
@endif

<style>
    .report-table th, .report-table td { border-color: var(--soft-border, #D2D6DA); }
    .report-table .table-light th { background: #eef1f5; }
    .report-balance-row { background: #fff8e1; }
    .report-payment-row td { background: #f7f8fa; color: #5b6470; font-size: .92em; }
    .report-payment-row td:nth-child(2) { padding-left: 2rem; }
    @media print {
        @page { size: A4 portrait; margin: 14mm; }
        .sidebar, .topbar, .mobile-toggle, .report-filters-card, .heading button, .global-search, .notification-button { display: none !important; }
        .main-content, main, .content { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        .card { box-shadow: none !important; border: 0 !important; }
        .report-table { width: 100%; border-collapse: collapse !important; }
        .report-table thead { display: table-header-group; }
        .report-table tr { page-break-inside: avoid; break-inside: avoid; }
        .report-table th, .report-table td { border: 1px solid #555 !important; }
    }
</style>
<script>
    (() => {
        const form = document.querySelector('.report-filters-card form');
        if (!form) return;
        const type = document.getElementById('reportType');
        const period = document.getElementById('reportPeriod');
        const from = document.getElementById('reportFrom');
        const to = document.getElementById('reportTo');
        const customFrom = document.getElementById('customFrom');
        const customTo = document.getElementById('customTo');
        const syncFilters = () => {
            const customerFilter = document.querySelector('.report-customer-filter');
            customerFilter.classList.toggle('d-none', type.value !== 'customers');
            document.querySelector('.report-supplier-filter').classList.toggle('d-none', type.value !== 'suppliers');
            const showItems = document.querySelector('.report-show-items-filter');
            showItems.classList.toggle('d-none', type.value !== 'customers' || !document.getElementById('reportCustomer').value);
        };
        type.addEventListener('change', syncFilters);
        document.getElementById('reportCustomer').addEventListener('change', syncFilters);
        syncFilters();
        const setPreset = preset => {
            period.value = preset;
            const now = new Date();
            const dateString = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
            if (preset === 'week') {
                const start = new Date(now);
                const day = (start.getDay() + 6) % 7;
                start.setDate(start.getDate() - day);
                const end = new Date(start);
                end.setDate(start.getDate() + 6);
                from.value = customFrom.value = dateString(start);
                to.value = customTo.value = dateString(end);
            } else if (preset === 'year') {
                from.value = customFrom.value = `${now.getFullYear()}-01-01`;
                to.value = customTo.value = `${now.getFullYear()}-12-31`;
            } else {
                from.value = customFrom.value = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-01`;
                to.value = customTo.value = dateString(new Date(now.getFullYear(), now.getMonth() + 1, 0));
            }
        };
        document.querySelectorAll('.period-preset').forEach(button => button.addEventListener('click', () => {
            setPreset(button.dataset.preset);
            form.requestSubmit();
        }));
        customFrom.addEventListener('change', () => { period.value = 'custom'; });
        customTo.addEventListener('change', () => { period.value = 'custom'; });
        form.addEventListener('submit', event => {
            if (period.value === 'custom') {
                if (!customFrom.value || !customTo.value || customTo.value < customFrom.value) {
                    event.preventDefault();
                    customTo.setCustomValidity('Enter a valid date range.');
                    customTo.reportValidity();
                    customTo.addEventListener('input', () => customTo.setCustomValidity(''), { once: true });
                    return;
                }
                customTo.setCustomValidity('');
                from.value = customFrom.value;
                to.value = customTo.value;
            }
        });
    })();
</script>
