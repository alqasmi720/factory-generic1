<section class="hero-banner">
    <div>
        <div class="hero-date"><i class="bi bi-calendar3 me-2"></i>{{now()->format('l, d F Y')}}</div>
        <h1>Welcome back, {{auth()->user()->name}}!</h1>
        <p>Plant-wide orders, payments, schedules, and floor activity at a glance.</p>
    </div>
    <div class="hero-actions">
        @if(auth()->user()->role!=='Operational Staff')<a href="/?page_name=new-order" class="btn hero-primary"><i class="bi bi-plus-lg me-1"></i>New Work Order</a>@endif
        <button type="button" class="btn hero-secondary" onclick="window.print()"><i class="bi bi-download me-1"></i>Export Reports</button>
    </div>
</section>

@php($dashboardKpis=[
    ['Orders today',$todayOrders,'Customer orders placed today','bi-receipt','soft-grad-emerald','Today','Units ordered: '.$todayUnitsOrdered,'Open the orders list for details','/?page_name=orders&from='.today()->toDateString().'&to='.today()->toDateString()],
    ['Active Orders',$activeOrders,'Orders in the production workflow','bi-box-seam','soft-grad-info','Live','Pending: '.$pendingOrders,'In production: '.$inProductionOrders,'/?page_name=orders&active=1'],
    ['Ready for Delivery',$ready,'Orders ready to dispatch','bi-check2-circle','soft-grad-amber','Ready',$ready.' awaiting delivery','Open orders list','/?page_name=orders&status='.urlencode('Ready for Delivery')],
    ['Customer Balances',$currencyCode.' '.number_format($receivable,0),'Outstanding customer receivables','bi-wallet2','soft-grad-indigo','Current','Non-cancelled order ledger','Open balance report','/?page_name=reports#customer-balances'],
    ['Supplier Balances',$currencyCode.' '.number_format($payable,0),'Outstanding supplier payables','bi-cash-stack','soft-grad-dark','Current','Open purchase ledger','Open balance report','/?page_name=reports#supplier-balances'],
    ['Received Today',$currencyCode.' '.number_format($receivedToday,0),'Customer payments recorded today','bi-arrow-down-left','soft-grad-emerald','Today',$todayCustomerPaymentCount.' customer payments','Supplier paid: '.$currencyCode.' '.number_format($paidToday,0),'/?page_name=transactions&from='.today()->toDateString().'&to='.today()->toDateString()],
    ['Expenses today',$currencyCode.' '.number_format($todayExpenses,0),'Expenses recorded today','bi-wallet2','soft-grad-amber','Today',$todayExpenseCount.' expense entries','Recorded for today','/?page_name=expenses&period=daily'],
    ['Employees Present',$presentEmployees,'Employees marked present today','bi-person-check','soft-grad-info','Today','Checked in: '.$checkedInEmployees,'Attendance recorded','/?page_name=employees'],
])

<div class="section-heading">
    <div><span class="eyebrow">Operational overview</span><h2>Factory at a glance</h2></div>
    <span class="live-indicator"><i></i>Live records</span>
</div>
<div class="dashboard-grid">
    @foreach($dashboardKpis as [$label,$value,$note,$icon,$gradClass,$tag,$detailA,$detailB,$url])
        @if(auth()->user()->role!=='Operational Staff' || !in_array($label,['Customer Balances','Supplier Balances','Received Today']))
        <a class="dashboard-kpi" href="{{$url}}">
            <div class="kpi-top">
                <div>
                    <div class="kpi-label mt-0">{{$label}}</div>
                    <div class="kpi-value tabular-nums" data-count-value="{{ preg_replace('/[^0-9.\\-]/', '', (string) $value) }}" data-count-final="{{ $value }}">{{$value}}</div>
                </div>
                <span class="kpi-icon {{$gradClass}}"><i class="bi {{$icon}}"></i></span>
            </div>
            <div class="kpi-note">{{$note}}</div>
            <div class="kpi-breakdown">
                <span><i class="dot dot-green"></i>{{$detailA}}</span>
                <span><i class="dot dot-amber"></i>{{$detailB}}</span>
            </div>
        </a>
        @endif
    @endforeach
</div>

<div class="section-heading mt-4">
    <div><span class="eyebrow">Needs attention</span><h2>Operational queues & alerts</h2></div>
    <a class="text-link" href="/?page_name=orders">View all orders <i class="bi bi-arrow-right"></i></a>
</div>
<div class="queue-grid">
    @if(auth()->user()->role!=='Operational Staff')
    <section class="panel-card">
        <div class="panel-heading">
            <div><h3>Pending supplier & order invoices</h3><p>Open documents with an outstanding balance</p></div>
            <span class="panel-icon"><i class="bi bi-receipt-cutoff"></i></span>
        </div>
        <div class="invoice-list">
            @foreach($pendingOrderInvoices as $invoice)
                @php($paid=(float)$ledger->orderPaid($invoice->id))
                <a class="invoice-row" href="/?page_name=order&id={{$invoice->id}}">
                    <span class="queue-avatar">{{strtoupper(substr(trim($invoice->party_name),0,2))}}</span>
                    <span class="invoice-info">
                        <strong>{{$invoice->party_name}}</strong>
                        <small>{{$invoice->number}} · Order · {{\Carbon\Carbon::parse($invoice->ordered_at)->format('d M Y')}}</small>
                        <span class="invoice-paid">Paid {{ $currencyCode }} {{number_format($paid,0)}} <i class="dot dot-amber"></i> Remaining {{ $currencyCode }} {{number_format(max(0,(float)$invoice->total-$paid),0)}}</span>
                    </span>
                    <span class="invoice-total"><span class="status Pending">Pending</span><strong>{{ $currencyCode }} {{number_format($invoice->total,0)}}</strong></span>
                </a>
            @endforeach
            @foreach($pendingPurchaseInvoices as $invoice)
                @php($paid=(float)$ledger->purchasePaid($invoice->id))
                <div class="invoice-row">
                    <span class="queue-avatar avatar-amber">{{strtoupper(substr(trim($invoice->party_name),0,2))}}</span>
                    <span class="invoice-info">
                        <strong>{{$invoice->party_name}}</strong>
                        <small>{{$invoice->number}} · Supplier purchase · {{\Carbon\Carbon::parse($invoice->purchased_at)->format('d M Y')}}</small>
                        <span class="invoice-paid">Paid {{ $currencyCode }} {{number_format($paid,0)}} <i class="dot dot-amber"></i> Remaining {{ $currencyCode }} {{number_format(max(0,(float)$invoice->total-$paid),0)}}</span>
                    </span>
                    <span class="invoice-total"><span class="status Pending">Pending</span><strong>{{ $currencyCode }} {{number_format($invoice->total,0)}}</strong></span>
                </div>
            @endforeach
            @if(!$pendingOrderInvoices->count() && !$pendingPurchaseInvoices->count())
                <div class="queue-empty"><i class="bi bi-check2-circle"></i><span>No outstanding invoices.</span></div>
            @endif
        </div>
    </section>
    @endif
    <section class="panel-card">
        <div class="panel-heading">
            <div><h3>Overdue shipments & critical alerts</h3><p>Orders past their expected delivery date</p></div>
            <span class="panel-icon panel-icon-danger"><i class="bi bi-exclamation-triangle"></i></span>
        </div>
        <div class="alert-list">
            @forelse($overdueOrders as $alert)
                @php($daysOverdue=\Carbon\Carbon::parse($alert->expected_at)->diffInDays(today()))
                <article class="shipment-alert">
                    <span class="alert-icon"><i class="bi bi-truck"></i></span>
                    <div class="alert-copy">
                        <strong>{{$alert->number}} · {{$alert->customer}}</strong>
                        <span class="alert-tag">{{$alert->status}} · {{$daysOverdue}} {{\Illuminate\Support\Str::plural('day',$daysOverdue)}} overdue</span>
                        <small>Expected {{\Carbon\Carbon::parse($alert->expected_at)->format('d M Y')}}</small>
                    </div>
                    <a class="btn btn-resolve" href="/?page_name=order&id={{$alert->id}}">Resolve</a>
                </article>
            @empty
                <div class="queue-empty"><i class="bi bi-shield-check"></i><span>No overdue shipments or alerts.</span></div>
            @endforelse
        </div>
    </section>
</div>

<div class="section-heading mt-4">
    <div><span class="eyebrow">Performance</span><h2>Orders & workflow health</h2></div>
</div>
<div class="analytics-grid">
    <section class="panel-card chart-panel">
        <div class="panel-heading">
            <div><h3>Order value overview</h3><p>Recorded order value, excluding cancelled orders</p></div>
            <div class="period-switch">
                @foreach(['monthly'=>'Monthly','weekly'=>'Weekly','daily'=>'Daily'] as $period=>$caption)
                    <a class="period-toggle {{$chartPeriod===$period?'active':''}}" href="/?page_name=dashboard&chart_period={{$period}}">{{$caption}}</a>
                @endforeach
            </div>
        </div>
        @php($chartMax=max(1,(float)$orderValueChart->max('value')))
        <div class="bar-chart" role="img" aria-label="Order value by {{$chartPeriod==='daily'?'day':($chartPeriod==='weekly'?'week':'month')}}">
            @foreach($orderValueChart as $bar)
                @php($barHeight=max(5,((float)$bar['value']/$chartMax)*100))
                <div class="bar-column">
                    <div class="bar-track"><span class="bar-fill" style="height:{{$barHeight}}%" title="{{ $currencyCode }} {{number_format($bar['value'],0)}}"></span></div>
                    <span class="bar-label">{{$bar['label']}}</span>
                </div>
            @endforeach
        </div>
        <div class="chart-footnote">
            <span><i class="dot dot-green"></i>Order value ({{ $currencyCode }})</span>
            <a href="/?page_name=orders">Open orders <i class="bi bi-arrow-up-right"></i></a>
        </div>
    </section>
    <section class="panel-card">
        <div class="panel-heading">
            <div><h3>Order status distribution</h3><p>Current order count by workflow status</p></div>
            <span class="panel-icon"><i class="bi bi-pie-chart"></i></span>
        </div>
        @php($statusColors=['Pending'=>'#F59E0B','In Production'=>'#2152FF','Ready for Delivery'=>'#7928CA','Delivered'=>'#17AD37','Cancelled'=>'#EA0606'])
        @php($statusTotal=max(1,(int)$orderStatusBreakdown->sum('count')))
        @php($statusOffset=0)
        @php($statusStops=[])
        @foreach($orderStatusBreakdown as $status)
            @php($statusEnd=$statusOffset+($status->count/$statusTotal*100))
            @php($statusStops[]=sprintf('%s %.2f%% %.2f%%',$statusColors[$status->status]??'#9ca3af',$statusOffset,$statusEnd))
            @php($statusOffset=$statusEnd)
        @endforeach
        <div class="status-chart-wrap">
            <div class="status-donut" style="background:{{count($statusStops)?'conic-gradient('.implode(',',$statusStops).')':'#eef2f4'}}">
                <div><strong>{{$orderStatusBreakdown->sum('count')}}</strong><span>orders</span></div>
            </div>
            <div class="status-legend">
                @forelse($orderStatusBreakdown as $status)
                    <div><i style="background:{{$statusColors[$status->status]??'#9ca3af'}}"></i><span>{{$status->status}}</span><strong>{{$status->count}}</strong></div>
                @empty
                    <div class="text-secondary small">No order records yet.</div>
                @endforelse
            </div>
        </div>
    </section>
</div>

<section class="panel-card recent-orders-panel">
    <div class="panel-heading">
        <div><h3>Recent orders</h3><p>Latest customer work orders recorded</p></div>
        <a class="btn btn-outline-secondary btn-sm" href="/?page_name=orders">View all</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($recentOrders as $row)
                    <tr>
                        <td><a href="/?page_name=order&id={{$row->id}}">{{$row->number}}</a></td>
                        <td>{{$row->customer}}</td>
                        <td>{{\Carbon\Carbon::parse($row->ordered_at)->format('d M Y')}}</td>
                        <td>{{ $currencyCode }} {{number_format($row->total,2)}}</td>
                        <td><span class="status {{Str::slug($row->status)}}">{{$row->status}}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-soft.empty icon="bi-inbox" title="No orders yet" message="Start with a new customer order." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
