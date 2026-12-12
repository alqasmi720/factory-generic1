<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ ucfirst(str_replace('-',' ',$page)) }} · {{ $companyName }}</title>
    <link href="{{ parse_url(asset('vendor/bootstrap/css/bootstrap.min.css'), PHP_URL_PATH) }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ parse_url(asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css'), PHP_URL_PATH) }}">
    @include('factory-theme')
    <link href="{{ parse_url(asset('css/animations.css'), PHP_URL_PATH) }}" rel="stylesheet">
</head>
<body>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="/?page_name=dashboard">
            <span class="brandmark"><i class="bi bi-buildings"></i></span>
            <span>{{ $companyName }}<small class="d-block">Manufacturing Platform</small></span>
        </a>
        @php($navGroups=[
            ['Overview',[['dashboard','Dashboard','bi-grid-1x2']]],
            ['Orders',[['orders','Orders','bi-receipt'],['production','Production','bi-gear']]],
            ['Customers & suppliers',[['customers','Customers','bi-people'],['suppliers','Suppliers','bi-truck']]],
            ['Finance',[['purchases','Purchases','bi-bag'],['installments','Installments','bi-calendar2-week'],['transactions','Payments','bi-cash-coin'],['expenses','Expenses','bi-wallet2'],['reports','Reports','bi-bar-chart']]],
            ['People',[
                ['employees','Employees','bi-people'],
                ['attendance','Attendance','bi-calendar-check'],
                ['payroll','Payroll','bi-cash-stack'],
                ['departments','Departments','bi-diagram-3'],
            ]],
            ['Administration',[['audit','Audit history','bi-clock-history'],['imports','Opening balances / Import','bi-upload'],['backup','Backup & restore','bi-database-down'],['users','User Management','bi-person-gear'],['settings','Settings','bi-sliders']]],
        ])
        @php($activeNav=match(true){
            in_array($page,['new-order','edit-order','order'])=>'orders',
            in_array($page,['customer','new-customer'])=>'customers',
            in_array($page,['supplier','new-supplier'])=>'suppliers',
            in_array($page,['purchase','new-purchase'])=>'purchases',
            in_array($page,['employee'])=>'employees',
            in_array($page,['allocate'])=>'transactions',
            default=>$page
        })
        @foreach($navGroups as [$group,$links])
            @php($visibleLinks = collect($links)->filter(fn($item) =>
                (!in_array($item[0],['users','settings','audit','imports','backup']) || auth()->user()->role==='Administrator / Owner')
                && (!in_array($item[0],['reports','transactions','purchases','installments','expenses','customers','suppliers','departments','payroll']) || auth()->user()->role!=='Operational Staff')
                && (!in_array($item[0],['departments']) || auth()->user()->role!=='Accounts Staff')
            ))
            @if($visibleLinks->isNotEmpty())
                <div class="nav-label">{{$group}}</div>
                @foreach($visibleLinks as [$key,$label,$icon])
                    <a class="side-link {{ $activeNav===$key?'active':'' }}" href="/?page_name={{$key}}">
                        <span class="side-icon"><i class="bi {{$icon}}"></i></span>
                        <span>{{$label}}</span>
                        @if($key==='orders' && $sidebarActiveOrders)
                            <span class="nav-badge">{{$sidebarActiveOrders}}</span>
                        @elseif($key==='transactions' && $sidebarPaymentCount)
                            <span class="nav-badge nav-badge-amber">{{$sidebarPaymentCount}}</span>
                        @elseif($key==='installments' && $sidebarOverdueInstallments)
                            <span class="nav-badge nav-badge-amber">{{$sidebarOverdueInstallments}}</span>
                        @endif
                    </a>
                @endforeach
            @endif
        @endforeach

        <div class="side-foot">
            <div class="side-foot-card">
                <span class="brandmark" style="width:32px;height:32px;flex:0 0 32px;font-size:12px;border-radius:9px">{{strtoupper(substr(auth()->user()->name,0,1))}}</span>
                <span class="flex-grow-1 min-w-0">
                    <strong class="d-block text-truncate" style="color:var(--soft-ink);font-size:12.5px">{{auth()->user()->name}}</strong>
                    <span class="d-block text-truncate" style="font-size:10.5px">{{auth()->user()->role}}</span>
                </span>
                <form method="post" action="/logout">@csrf<button class="btn btn-sm btn-light" aria-label="Sign out" title="Sign out"><i class="bi bi-box-arrow-right"></i></button></form>
            </div>
        </div>
    </aside>

    <a class="skip-link" href="#main-content">Skip to content</a>

    @php([$crumbGroup, $crumbCurrent] = match($page) {
        'dashboard' => ['Overview', 'Dashboard'],
        'search' => ['Overview', 'Search Results'],
        'product' => ['Products', $record->product_code ?? 'Product Details'],
        'new-product' => ['Products', 'Add Product'],
        'edit-product' => ['Products', 'Edit ' . ($record->product_code ?? 'Product')],
        'orders' => ['Production', 'Orders'],
        'order' => ['Orders', $record->number ?? 'Order Details'],
        'new-order' => ['Orders', 'Create Order'],
        'edit-order' => ['Orders', 'Edit ' . ($record->number ?? 'Order')],
        'production' => ['Production', 'Production Queue'],
        'customers' => ['Customers & Suppliers', 'Customers'],
        'customer' => ['Customers', $record->name ?? 'Customer Account'],
        'new-customer' => ['Customers', isset($record) && $record ? 'Edit ' . $record->name : 'Add Customer'],
        'suppliers' => ['Customers & Suppliers', 'Suppliers'],
        'supplier' => ['Suppliers', $record->name ?? 'Supplier Account'],
        'new-supplier' => ['Suppliers', isset($record) && $record ? 'Edit ' . $record->name : 'Add Supplier'],
        'purchases' => ['Finance', 'Purchases'],
        'purchase' => ['Purchases', $record->number ?? 'Purchase Details'],
        'new-purchase' => ['Purchases', 'Record Purchase'],
        'transactions' => ['Finance', 'Payments & Transactions'],
        'allocate' => ['Payments', 'Allocate ' . ($allocationPayment->number ?? 'Payment')],
        'expenses' => ['Finance', 'Expenses'],
        'reports' => ['Finance', 'Reports'],
        'employees' => ['People', 'Employees'],
        'employee' => ['Employees', $employee->name ?? 'Employee Profile'],
        'attendance' => ['People', 'Attendance'],
        'payroll' => ['People', 'Payroll'],
        'departments' => ['People', 'Departments'],
        'audit' => ['Administration', 'Audit History'],
        'imports' => ['Administration', 'CSV Import'],
        'backup' => ['Administration', 'Backup & Restore'],
        'users' => ['Administration', 'User Management'],
        'settings' => ['Administration', 'Settings'],
        'installments' => ['Finance', 'Installments'],
        default => ['Workspace', ucfirst(str_replace('-', ' ', $page))],
    })

    <main class="main" id="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="btn btn-light mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('show')" aria-label="Toggle navigation" aria-expanded="false">
                    <i class="bi bi-list"></i>
                </button>
                <div class="breadcrumb">
                    <i class="bi bi-house-door"></i>
                    <span>{{ $crumbGroup }}</span>
                    <i class="bi bi-chevron-right"></i>
                    <strong>{{ $crumbCurrent }}</strong>
                </div>
            </div>
            <div class="topbar-actions">
                <form method="get" action="/" class="global-search" role="search">
                    <input type="hidden" name="page_name" value="search">
                    <label class="visually-hidden" for="globalSearch">Search customers, suppliers, or orders</label>
                    <i class="bi bi-search search-icon" aria-hidden="true"></i>
                    <input id="globalSearch" name="search" value="{{$page==='search'?request('search'):''}}" placeholder="Search..." autocomplete="off">
                    <kbd>⌘ K</kbd>
                    <button class="visually-hidden" aria-label="Search">Search</button>
                </form>
                <div class="header-actions">
                    <a class="icon-button notification-button" href="/?page_name=orders&active=1" aria-label="Active orders and alerts">
                        <i class="bi bi-bell"></i>
                        @if($sidebarOverdueOrders)<span class="notification-dot">{{$sidebarOverdueOrders}}</span>@endif
                    </a>
                    <button type="button" class="icon-button" id="themeToggle" aria-label="Toggle dark mode">
                        <i class="bi bi-moon-stars"></i>
                    </button>
                    <div class="dropdown">
                        <button class="profile-pill dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="profile-avatar">{{strtoupper(substr(auth()->user()->name,0,1))}}</span>
                            <span class="profile-copy">
                                <strong>{{auth()->user()->name}}</strong>
                                <small>{{auth()->user()->role}}</small>
                            </span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end profile-menu">
                            <div class="px-3 py-2">
                                <strong class="d-block" style="color:var(--soft-ink)">{{auth()->user()->name}}</strong>
                                <small class="text-secondary">{{auth()->user()->role}}</small>
                            </div>
                            <div class="dropdown-divider"></div>
                            <form method="post" action="/logout" class="px-3 pb-2">
                                @csrf
                                <button class="btn btn-outline-secondary w-100 btn-sm">Sign out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="content{{ $errors->any() ? ' has-validation-errors' : '' }}" data-has-success="{{ session('success') ? '1' : '0' }}">

            @if($page==='search')
                @include('dashboard.search')
            @elseif($page==='employees')
                @include('hr.employees')
            @elseif($page==='employee')
                @include('hr.employee')
            @elseif($page==='attendance')
                @include('hr.attendance')
            @elseif($page==='payroll')
                @include('hr.payroll')
            @elseif($page==='departments')
                @include('hr.departments')
            @elseif($page==='expenses')
                @include('finance.expenses')
            @elseif($page==='backup')
                @include('admin.backup')
            @elseif($page==='dashboard')
                @include('dashboard.dashboard')
            @elseif($page==='customers' || $page==='suppliers')
                @include('parties.customers-suppliers')
            @elseif($page==='new-customer' || $page==='new-supplier')
                @include('parties.new-customer-supplier')
            @elseif($page==='new-purchase')
                @include('purchases.new-purchase')
            @elseif($page==='purchase')
                @include('purchases.purchase')
            @elseif($page==='customer' || $page==='supplier')
                @include('parties.customer-supplier')
            @elseif($page==='orders')
                @include('orders.orders')
            @elseif($page==='new-order' || $page==='edit-order')
                @include('orders.new-order-edit-order')
            @elseif($page==='order')
                @include('orders.order')
            @elseif($page==='production')
                @include('orders.production')
            @elseif($page==='users')
                @include('admin.users')
            @elseif($page==='settings')
                @include('admin.settings')
            @elseif($page==='installments')
                @include('finance.installments')
            @elseif($page==='purchases')
                @include('purchases.purchases')
            @elseif($page==='allocate')
                @include('finance.allocate')
            @elseif($page==='transactions')
                @include('finance.transactions')
            @elseif($page==='audit')
                @include('admin.audit')
            @elseif($page==='imports')
                @include('admin.imports')
            @elseif($page==='reports')
                @include('finance.reports')
            @endif
        </div>
    </main>
</div>

@php($toastItems = collect([
    ['type' => 'info', 'message' => session('info'), 'icon' => 'bi-info-circle-fill'],
    ['type' => 'success', 'message' => session('success'), 'icon' => 'bi-check-circle-fill'],
    ['type' => 'warning', 'message' => session('warning'), 'icon' => 'bi-exclamation-triangle-fill'],
    ['type' => 'error', 'message' => session('error') ?: ($errors->any() ? 'Please review the form. ' . implode(' · ', $errors->all()) : null), 'icon' => 'bi-x-circle-fill'],
])->filter(fn ($toast) => filled($toast['message'])))
@if($toastItems->isNotEmpty())
    <div class="app-toast-container position-fixed top-0 end-0 p-3" aria-live="polite" aria-atomic="true">
        @foreach($toastItems as $toast)
            <div class="toast app-toast app-toast-{{ $toast['type'] }}" role="{{ $toast['type'] === 'error' ? 'alert' : 'status' }}" data-bs-delay="7500">
                <div class="d-flex align-items-center">
                    <div class="toast-body"><i class="bi {{ $toast['icon'] }} app-toast-icon" aria-hidden="true"></i><span>{{ $toast['message'] }}</span></div>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        @endforeach
    </div>
@endif

<script src="{{ parse_url(asset('vendor/bootstrap/js/bootstrap.bundle.min.js'), PHP_URL_PATH) }}"></script>
<script src="{{ parse_url(asset('js/animations.js'), PHP_URL_PATH) }}"></script>
<script>
    (() => {
        const portalModal = (modal) => {
            if (modal && modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        };

        const portalAllModals = () => {
            document.querySelectorAll('.modal').forEach(portalModal);
        };

        portalAllModals();
        document.addEventListener('DOMContentLoaded', () => {
            portalAllModals();

            document.querySelectorAll('.modal').forEach((modal) => {
                const hasServerErrors = modal.querySelector('.is-invalid, .invalid-feedback, .alert-danger');
                if (hasServerErrors && window.bootstrap) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        });

        document.addEventListener('show.bs.modal', (event) => portalModal(event.target));
        document.addEventListener('shown.bs.modal', (event) => {
            portalModal(event.target);
            const focusTarget = event.target.querySelector('[autofocus], input:not([type="hidden"]), textarea, select');
            focusTarget?.focus();
        });

        if (window.MutationObserver) {
            new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    mutation.addedNodes.forEach((node) => {
                        if (!(node instanceof Element)) return;
                        if (node.matches('.modal')) portalModal(node);
                        node.querySelectorAll('.modal').forEach(portalModal);
                    });
                });
            }).observe(document.body, { childList: true, subtree: true });
        }
    })();

    document.querySelectorAll('.app-toast').forEach((toast) => bootstrap.Toast.getOrCreateInstance(toast).show());
</script>
<script>(()=>{const rows=document.getElementById('allocationRows');if(!rows)return;const tpl=document.getElementById('allocationTemplate');const add=()=>{const row=tpl.content.firstElementChild.cloneNode(true);const n=rows.children.length;row.querySelectorAll('[data-name]').forEach(el=>el.name=`allocations[${n}][${el.dataset.name}]`);row.querySelector('.remove-allocation').addEventListener('click',()=>row.remove());rows.appendChild(row)};document.getElementById('addAllocation').addEventListener('click',add);add()})();</script>
<script>(()=>{const select=document.getElementById('payEmployee'),form=document.getElementById('employeePayForm'),amount=document.getElementById('payAmount');if(!select)return;select.addEventListener('change',()=>{const option=select.selectedOptions[0];amount.value=option?.dataset.pay||'';form.action='/employees/'+select.value+'/pay'})})();</script>
<script>(()=>{const search=document.getElementById("globalSearch"),toggle=document.querySelector(".mobile-toggle"),sidebar=document.getElementById("sidebar");if(search){document.addEventListener("keydown",event=>{if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==="k"){event.preventDefault();search.focus();search.select()}});search.form.addEventListener("submit",()=>{const button=search.form.querySelector("button");button.disabled=true;button.innerHTML="Searching…"})}const details=document.getElementById("quickCustomer"),customerSelect=document.getElementById("existingCustomer"),customerName=document.getElementById("quickCustomerName");if(details&&customerSelect&&customerName){const syncCustomerEntry=()=>{customerSelect.disabled=details.open;customerSelect.required=!details.open;customerName.required=details.open;if(details.open)customerSelect.value="";else customerName.value=""};details.addEventListener("toggle",syncCustomerEntry);syncCustomerEntry()}if(toggle&&sidebar){toggle.addEventListener("click",()=>toggle.setAttribute("aria-expanded",sidebar.classList.contains("show")?"true":"false"));sidebar.querySelectorAll("a").forEach(link=>link.addEventListener("click",()=>{sidebar.classList.remove("show");toggle.setAttribute("aria-expanded","false")}));document.addEventListener("keydown",event=>{if(event.key==="Escape"&&sidebar.classList.contains("show")){sidebar.classList.remove("show");toggle.setAttribute("aria-expanded","false");toggle.focus()}})}})();</script>
</body>
</html>
