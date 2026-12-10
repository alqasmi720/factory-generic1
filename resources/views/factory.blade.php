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
            ['Production',[['products','Products','bi-box-seam'],['orders','Orders','bi-receipt'],['production','Production','bi-gear']]],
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
            in_array($page,['product','new-product','edit-product'])=>'products',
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
                && (!in_array($item[0],['products','reports','transactions','purchases','installments','expenses','customers','suppliers','departments','payroll']) || auth()->user()->role!=='Operational Staff')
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
        'products' => ['Production', 'Products'],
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
            @elseif($page==='products')
                @include('products.products')
            @elseif($page==='product')
                @include('products.product')
            @elseif($page==='new-product' || $page==='edit-product')
                @include('products.product-form')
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

<template id="itemTemplate"><div class="item-row border rounded-3 p-3 mb-3"><div class="d-flex justify-content-between align-items-center mb-3"><strong class="item-heading">Item</strong><button class="btn btn-sm btn-light text-danger remove-item" type="button"><i class="bi bi-trash"></i><span class="visually-hidden">Remove item</span></button></div><input type="hidden" data-field="product_id"><input type="hidden" data-field="product_type"><input type="hidden" data-field="paper_grade"><input type="hidden" data-field="paper_type"><div class="row g-2"><div class="col-12"><label class="form-label">Product *</label><div class="product-search-wrap position-relative"><div class="input-group"><span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-secondary"></i></span><input type="text" class="form-control border-start-0 product-search-input" placeholder="Search product by code, name, type, paper grade or type..." autocomplete="off"></div><div class="list-group position-absolute w-100 shadow-sm mt-1 d-none product-search-results" style="z-index:1050;max-height:240px;overflow-y:auto"></div></div><div class="product-selected-box d-none border rounded-3 p-2 bg-light mt-1"><div class="d-flex justify-content-between align-items-start gap-2"><div><div class="fw-semibold product-selected-title"></div><div class="small text-secondary product-selected-meta"></div></div><button type="button" class="btn btn-sm btn-outline-secondary change-product-btn">Change</button></div></div></div><div class="col-4"><label class="form-label">Length</label><input class="form-control" type="number" min="0" step=".01" data-field="length"></div><div class="col-4"><label class="form-label">Width</label><input class="form-control" type="number" min="0" step=".01" data-field="width"></div><div class="col-4"><label class="form-label">Height</label><input class="form-control" type="number" min="0" step=".01" data-field="height"></div><div class="col-4"><label class="form-label">Unit</label><select class="form-select" data-field="unit"><option>mm</option><option>cm</option><option>inch</option><option>pcs</option></select></div><div class="col-4"><label class="form-label">Quantity *</label><input class="form-control quantity" type="number" min="1" step="1" value="1" data-field="quantity" required></div><div class="col-4"><label class="form-label">Approved unit price *</label><input class="form-control price" type="number" min="0" step=".01" value="0" data-field="unit_price" required></div><div class="col-12"><label class="form-label">Item notes</label><input class="form-control" data-field="notes"></div></div><div class="text-end small mt-2 text-secondary">Line total: <strong class="line-total text-dark">PKR 0.00</strong></div></div></template>
<script src="{{ parse_url(asset('vendor/bootstrap/js/bootstrap.bundle.min.js'), PHP_URL_PATH) }}"></script>
<script src="{{ parse_url(asset('js/animations.js'), PHP_URL_PATH) }}"></script>
<script>
    document.querySelectorAll('.app-toast').forEach((toast) => bootstrap.Toast.getOrCreateInstance(toast).show());
</script>
<script>
const initialItems=@json($editItems); (()=>{const list=document.getElementById('items');if(!list)return;const template=document.getElementById('itemTemplate');const add=document.getElementById('addItem');const form=document.getElementById('orderForm');const money=n=>'PKR '+Number(n||0).toLocaleString('en-PK',{minimumFractionDigits:2,maximumFractionDigits:2});function refresh(){let total=0;[...list.querySelectorAll('.item-row')].forEach((row,i)=>{row.querySelector('.item-heading').textContent='Item '+(i+1);const q=Number(row.querySelector('[data-field="quantity"]').value||0),p=Number(row.querySelector('[data-field="unit_price"]').value||0),line=q*p;total+=line;row.querySelector('.line-total').textContent=money(line);row.querySelectorAll('[data-field]').forEach(input=>input.name=`items[${i}][${input.dataset.field}]`)});const initial=Number(document.getElementById('initialPayment').value||0);document.getElementById('totalLabel').textContent=money(total);document.getElementById('balanceLabel').textContent=money(Math.max(0,total-initial))}function setSelectedProduct(row,product){row.querySelector('[data-field="product_id"]').value=product.id||'';row.querySelector('[data-field="product_type"]').value=product.product_type||'';row.querySelector('[data-field="paper_grade"]').value=product.paper_grade||'';row.querySelector('[data-field="paper_type"]').value=product.paper_type||'';const searchWrap=row.querySelector('.product-search-wrap'),selectedBox=row.querySelector('.product-selected-box'),titleEl=row.querySelector('.product-selected-title'),metaEl=row.querySelector('.product-selected-meta'),resultsEl=row.querySelector('.product-search-results');const code=product.product_code?product.product_code+' · ':'';const name=product.name||product.product_name||product.product_type||'Selected product';titleEl.textContent=code+name;const meta=[product.product_type,product.paper_type,product.paper_grade].filter(Boolean).join(' · ');metaEl.textContent=meta||'No additional specifications';searchWrap.classList.add('d-none');selectedBox.classList.remove('d-none');resultsEl.classList.add('d-none')}function clearSelectedProduct(row){row.querySelector('[data-field="product_id"]').value='';row.querySelector('[data-field="product_type"]').value='';row.querySelector('[data-field="paper_grade"]').value='';row.querySelector('[data-field="paper_type"]').value='';row.querySelector('.product-search-wrap').classList.remove('d-none');row.querySelector('.product-selected-box').classList.add('d-none');const searchInput=row.querySelector('.product-search-input');searchInput.value='';searchInput.focus()}function wireProductSearch(row){const searchInput=row.querySelector('.product-search-input'),resultsEl=row.querySelector('.product-search-results'),changeBtn=row.querySelector('.change-product-btn');let timer=null;async function fetchProducts(q){const res=await fetch('/products/search?q='+encodeURIComponent(q||''),{headers:{'Accept':'application/json'}});if(!res.ok)return;const items=await res.json();resultsEl.innerHTML='';if(!items.length){const empty=document.createElement('div');empty.className='list-group-item text-secondary small';empty.textContent='No active products match your search.';resultsEl.appendChild(empty)}else{items.forEach(p=>{const btn=document.createElement('button');btn.type='button';btn.className='list-group-item list-group-item-action text-start';const label=[p.product_code,p.name,p.product_type,p.paper_type,p.paper_grade].filter(Boolean).join(' | ');btn.textContent=label;btn.addEventListener('click',()=>setSelectedProduct(row,p));resultsEl.appendChild(btn)})}resultsEl.classList.remove('d-none')}searchInput.addEventListener('focus',()=>fetchProducts(searchInput.value));searchInput.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>fetchProducts(searchInput.value),180)});document.addEventListener('click',e=>{if(!row.contains(e.target))resultsEl.classList.add('d-none')});changeBtn.addEventListener('click',()=>clearSelectedProduct(row))}function newItem(){const row=template.content.firstElementChild.cloneNode(true);row.querySelector('.remove-item').addEventListener('click',()=>{row.remove();if(!list.children.length)newItem();refresh()});wireProductSearch(row);row.addEventListener('input',refresh);list.appendChild(row);refresh()}add.addEventListener('click',newItem);document.getElementById('initialPayment').addEventListener('input',refresh);form.addEventListener('submit',e=>{const missingProduct=[...list.querySelectorAll('.item-row')].find(r=>!r.querySelector('[data-field="product_id"]').value&&!r.querySelector('[data-field="product_type"]').value);if(missingProduct){e.preventDefault();alert('Please select a product for each order item.');missingProduct.querySelector('.product-search-input').focus();return}const total=[...list.querySelectorAll('.item-row')].reduce((s,r)=>s+Number(r.querySelector('.quantity').value||0)*Number(r.querySelector('.price').value||0),0),initial=Number(document.getElementById('initialPayment').value||0);if(initial>total){e.preventDefault();alert('Initial payment cannot exceed the order total.')} });if(initialItems.length){initialItems.forEach(item=>{newItem();const row=list.lastElementChild;for(const [key,value] of Object.entries(item)){const input=row.querySelector(`[data-field="${key}"]`);if(input&&value!==null)input.value=value}if(item.product_id||item.product_type){setSelectedProduct(row,item)}})}else newItem();refresh()})();
</script>
<script>(()=>{const rows=document.getElementById('allocationRows');if(!rows)return;const tpl=document.getElementById('allocationTemplate');const add=()=>{const row=tpl.content.firstElementChild.cloneNode(true);const n=rows.children.length;row.querySelectorAll('[data-name]').forEach(el=>el.name=`allocations[${n}][${el.dataset.name}]`);row.querySelector('.remove-allocation').addEventListener('click',()=>row.remove());rows.appendChild(row)};document.getElementById('addAllocation').addEventListener('click',add);add()})();</script>
<script>(()=>{const select=document.getElementById('payEmployee'),form=document.getElementById('employeePayForm'),amount=document.getElementById('payAmount');if(!select)return;select.addEventListener('change',()=>{const option=select.selectedOptions[0];amount.value=option?.dataset.pay||'';form.action='/employees/'+select.value+'/pay'})})();</script>
<script>(()=>{const search=document.getElementById("globalSearch"),toggle=document.querySelector(".mobile-toggle"),sidebar=document.getElementById("sidebar");if(search){document.addEventListener("keydown",event=>{if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==="k"){event.preventDefault();search.focus();search.select()}});search.form.addEventListener("submit",()=>{const button=search.form.querySelector("button");button.disabled=true;button.innerHTML="Searching…"})}const details=document.getElementById("quickCustomer"),customerSelect=document.getElementById("existingCustomer"),customerName=document.getElementById("quickCustomerName");if(details&&customerSelect&&customerName){const syncCustomerEntry=()=>{customerSelect.disabled=details.open;customerSelect.required=!details.open;customerName.required=details.open;if(details.open)customerSelect.value="";else customerName.value=""};details.addEventListener("toggle",syncCustomerEntry);syncCustomerEntry()}if(toggle&&sidebar){toggle.addEventListener("click",()=>toggle.setAttribute("aria-expanded",sidebar.classList.contains("show")?"true":"false"));sidebar.querySelectorAll("a").forEach(link=>link.addEventListener("click",()=>{sidebar.classList.remove("show");toggle.setAttribute("aria-expanded","false")}));document.addEventListener("keydown",event=>{if(event.key==="Escape"&&sidebar.classList.contains("show")){sidebar.classList.remove("show");toggle.setAttribute("aria-expanded","false");toggle.focus()}})}})();</script>
</body>
</html>
