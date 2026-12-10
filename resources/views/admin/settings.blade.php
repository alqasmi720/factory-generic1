<div class="heading">
    <div>
        <h1>System Settings</h1>
        <p>Configure factory details, documents, and employee attendance modes.</p>
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-12" id="order-form-fields">
        <div class="card p-4">
            <h2 class="section-title">Order form fields</h2>
            <p class="section-sub">Add optional order or item fields. Choice options go one per line. Hidden fields keep their saved values.</p>
            <form method="post" action="{{ route('settings.order-fields.save') }}" class="row g-3 mb-4">@csrf
                <div class="col-md-2"><label class="form-label">Applies to</label><select name="scope" class="form-select"><option value="order">Order</option><option value="order_item">Each item</option></select></div>
                <div class="col-md-2"><label class="form-label">Field key</label><input name="key" class="form-control" pattern="[A-Za-z0-9_-]+" required maxlength="80"></div>
                <div class="col-md-2"><label class="form-label">Label</label><input name="label" class="form-control" required maxlength="120"></div>
                <div class="col-md-2"><label class="form-label">Second-language label</label><input name="label_alt" class="form-control" maxlength="120"></div>
                <div class="col-md-2"><label class="form-label">Type</label><select name="type" class="form-select">@foreach(['text','textarea','number','decimal','currency','dropdown','multi-select','radio','checkbox','date','email','phone'] as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label">Section</label><input name="section" class="form-control" maxlength="80"></div>
                <div class="col-md-3"><label class="form-label">Help text</label><input name="help_text" class="form-control" maxlength="1000"></div>
                <div class="col-md-3"><label class="form-label">Choice options (one per line)</label><textarea name="options" class="form-control" rows="2"></textarea></div>
                <div class="col-md-2"><label class="form-label">Width</label><select name="column_width" class="form-select"><option>full</option><option>half</option><option>third</option></select></div>
                <div class="col-md-2"><label class="form-label">Order</label><input name="sort_order" type="number" class="form-control" value="0" min="0"></div>
                <div class="col-12 d-flex flex-wrap gap-3 align-items-center"><label><input type="checkbox" name="required" value="1"> Required</label>@foreach(['show_on_list'=>'List','show_on_invoice'=>'Invoice','show_in_statements'=>'Statements','show_in_reports'=>'Reports','show_in_export'=>'Export'] as $flag=>$label)<label><input type="checkbox" name="{{ $flag }}" value="1"> {{ $label }}</label>@endforeach<button class="btn btn-primary ms-auto">Add field</button></div>
            </form>
            <div class="table-wrap"><table class="table"><thead><tr><th>Field</th><th>Scope</th><th>Type</th><th>Position</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                @forelse($fieldDefinitions as $field)<tr><td>{{ $field->label }} <small class="text-secondary">{{ $field->key }}</small></td><td>{{ $field->scope === 'order_item' ? 'Each item' : 'Order' }}</td><td>{{ $field->type }}</td><td>{{ $field->section ?: 'Main' }} · {{ $field->sort_order }}</td><td>{{ $field->is_active ? 'Shown' : 'Hidden' }}</td><td class="d-flex gap-1"><form method="post" action="{{ route('settings.order-fields.toggle', $field->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $field->is_active ? 'Hide' : 'Show' }}</button></form>@foreach(['up','down'] as $direction)<form method="post" action="{{ route('settings.order-fields.move', [$field->id,$direction]) }}">@csrf<button class="btn btn-sm btn-outline-secondary" aria-label="Move {{ $direction }}">{{ $direction === 'up' ? '↑' : '↓' }}</button></form>@endforeach</td></tr>
                @empty<tr><td colspan="6" class="text-center text-secondary p-3">No custom fields defined.</td></tr>@endforelse
            </tbody></table></div>
        </div>
    </div>
    <div class="col-12" id="installment-plans">
        <div class="card p-4">
            <h2 class="section-title">Installment Plans</h2>
            <p class="section-sub">Set the schedule length, one-time charge, down payment, and due-date frequency.</p>
            <form method="post" action="{{ route('installment-plans.save') }}" class="row g-3 mb-4">@csrf
                <div class="col-md-3"><label class="form-label">Plan name</label><input class="form-control" name="name" required maxlength="120"></div>
                <div class="col-md-2"><label class="form-label">Number of payments</label><input class="form-control" type="number" name="duration" min="1" max="120" required></div>
                <div class="col-md-2"><label class="form-label">Additional charge (%)</label><input class="form-control" type="number" name="additional_charge_percent" min="0" step="0.01" value="0" required></div>
                <div class="col-md-2"><label class="form-label">Down payment (%)</label><input class="form-control" type="number" name="down_payment_percent" min="0" max="100" step="0.01" value="0" required></div>
                <div class="col-md-2"><label class="form-label">Frequency</label><select class="form-select" name="frequency"><option value="monthly">Monthly</option><option value="weekly">Weekly</option><option value="days">Every N days</option></select></div>
                <div class="col-md-1"><label class="form-label">Days</label><input class="form-control" type="number" name="interval_days" min="1" value="30"></div>
                <div class="col-12 d-flex gap-3 align-items-center"><label class="form-check-label"><input class="form-check-input" type="checkbox" name="allow_overrides" value="1"> Allow order overrides</label><label class="form-check-label"><input class="form-check-input" type="checkbox" name="active" value="1" checked> Active</label><button class="btn btn-primary ms-auto">Add plan</button></div>
            </form>
            <div class="table-wrap"><table class="table"><thead><tr><th>Plan</th><th>Payments</th><th>Charge</th><th>Down payment</th><th>Frequency</th><th>Status</th><th></th></tr></thead><tbody>
                @forelse($plans as $plan)<tr><td>{{ $plan->name }}</td><td>{{ $plan->duration }}</td><td>{{ $plan->additional_charge_percent }}%</td><td>{{ $plan->down_payment_percent }}%</td><td>{{ $plan->frequency === 'days' ? 'Every '.$plan->interval_days.' days' : ucfirst($plan->frequency) }}</td><td>{{ $plan->active ? 'Active' : 'Inactive' }}</td><td><form method="post" action="{{ route('installment-plans.toggle', $plan->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $plan->active ? 'Deactivate' : 'Activate' }}</button></form></td></tr>
                @empty<tr><td colspan="7" class="text-center text-secondary p-3">No plans yet.</td></tr>@endforelse
            </tbody></table></div>
        </div>
    </div>
    <div class="col-12">
        <div class="card p-4">
            <h2 class="section-title">Nali &amp; Kat Formula Configuration</h2>
            <p class="section-sub">Use Length, Width, Height, numbers, parentheses, and + − × ÷. Activate only a complete valid formula.</p>
            <div class="row g-3">
                @foreach(['nali'=>'Nali (نالی)', 'kat'=>'Kat (کاٹ)'] as $kind=>$label)
                    @php
                        $formula = $dimensionFormulas[$kind] ?? null;
                    @endphp
                    <div class="col-lg-6">
                        <form method="post" action="{{ route('settings.dimension-formula') }}" class="p-3 rounded-4" style="background:#F8F9FA">
                            @csrf<input type="hidden" name="kind" value="{{ $kind }}">
                            <h3 class="h5">{{ $label }}</h3>
                            <label class="form-label">Formula Name</label>
                            <input class="form-control mb-2" name="name" maxlength="120" required value="{{ old('kind')===$kind ? old('name') : ($formula->name ?? '') }}">
                            <label class="form-label">Formula Expression</label>
                            <input class="form-control formula-expression mb-2" name="expression" maxlength="500" required value="{{ old('kind')===$kind ? old('expression') : ($formula->expression ?? '') }}" placeholder="(Length + Height) / 2">
                            <div class="small text-secondary mb-2">Preview with Length=100, Width=50, Height=20: <strong class="formula-preview">—</strong></div>
                            <div class="d-flex justify-content-between align-items-center">
                                <label class="form-check-label"><input class="form-check-input" type="checkbox" name="active" value="1" @checked(old('kind')===$kind ? old('active') : ($formula->active ?? false))> Active</label>
                                <button class="btn btn-primary">Save {{ ucfirst($kind) }} Formula</button>
                            </div>
                            @if($errors->has('expression') && old('kind') === $kind)
                                <div class="text-danger small mt-2">{{ $errors->first('expression') }}</div>
                            @endif
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-4">
            <div class="mb-3">
                <h2 class="section-title"><i class="bi bi-clock-history me-2 text-primary"></i>Attendance & Shift Settings</h2>
                <p class="section-sub">Configure attendance method and standard working hours for the factory.</p>
            </div>
            @php
                $attMethod = optional($settings->firstWhere('key','attendance_method'))->value ?: 'check_in_out';
                $workingHours = optional($settings->firstWhere('key','standard_working_hours'))->value ?: '9';
                $startTime = optional($settings->firstWhere('key','work_start_time'))->value ?: '08:00';
                $endTime = optional($settings->firstWhere('key','work_end_time'))->value ?: '17:00';
            @endphp

            <form method="post" action="/settings" class="mb-3 p-3 rounded-4" style="background:#F8F9FA">
                @csrf
                <input type="hidden" name="key" value="attendance_method">
                <label class="form-label d-block">Attendance Recording Method</label>
                <p class="text-secondary small mb-2">Select how the factory records staff daily attendance:</p>
                <div class="d-flex gap-2 align-items-center">
                    <select name="value" class="form-select flex-grow-1">
                        <option value="check_in_out" {{ $attMethod === 'check_in_out' ? 'selected' : '' }}>
                            Mode B: Check In / Check Out (records times & calculates working hours)
                        </option>
                        <option value="present_absent" {{ $attMethod === 'present_absent' ? 'selected' : '' }}>
                            Mode A: Present / Absent (simple quick status)
                        </option>
                    </select>
                    <button class="btn btn-primary text-nowrap">Save Method</button>
                </div>
            </form>

            <form method="post" action="/settings" class="mb-3 p-3 rounded-4" style="background:#F8F9FA">
                @csrf
                <input type="hidden" name="key" value="standard_working_hours">
                <label class="form-label d-block">Standard Daily Working Hours</label>
                <p class="text-secondary small mb-2">Default target hours per shift (e.g. 8 or 9 hours):</p>
                <div class="d-flex gap-2 align-items-center">
                    <input type="number" step="0.5" min="1" max="24" name="value" value="{{ $workingHours }}" class="form-control" required style="max-width:140px">
                    <span class="text-secondary small">hours / day</span>
                    <button class="btn btn-outline-primary ms-auto text-nowrap">Save Hours</button>
                </div>
            </form>

            <div class="row g-3">
                <div class="col-sm-6">
                    <form method="post" action="/settings" class="p-3 rounded-4 h-100" style="background:#F8F9FA">
                        @csrf
                        <input type="hidden" name="key" value="work_start_time">
                        <label class="form-label">Shift Start Time</label>
                        <div class="d-flex gap-2">
                            <input type="time" name="value" value="{{ $startTime }}" class="form-control" required>
                            <button class="btn btn-sm btn-outline-primary">Save</button>
                        </div>
                    </form>
                </div>
                <div class="col-sm-6">
                    <form method="post" action="/settings" class="p-3 rounded-4 h-100" style="background:#F8F9FA">
                        @csrf
                        <input type="hidden" name="key" value="work_end_time">
                        <label class="form-label">Shift End Time</label>
                        <div class="d-flex gap-2">
                            <input type="time" name="value" value="{{ $endTime }}" class="form-control" required>
                            <button class="btn btn-sm btn-outline-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="section-title"><i class="bi bi-buildings me-2 text-primary"></i>Factory Business Details</h2>
                    <p class="section-sub">Company details used across invoices, payslips, and printouts.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Setting</th>
                            <th>Value</th>
                            <th style="width:100px" class="text-end">Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach([
                            'factory_name'=>'Factory Name',
                            'factory_address'=>'Factory Address',
                            'factory_phone'=>'Factory Phone',
                            'currency'=>'Currency Code',
                            'timezone'=>'Timezone',
                            'document_footer'=>'Document Footer'
                        ] as $key => $label)
                            <tr>
                                <td><span class="fw-semibold">{{ $label }}</span></td>
                                <td>
                                    <form id="settingForm_{{ $key }}" class="d-flex gap-2" method="post" action="/settings">
                                        @csrf
                                        <input type="hidden" name="key" value="{{ $key }}">
                                        <input class="form-control form-control-sm" name="value" value="{{ optional($settings->firstWhere('key',$key))->value }}" required>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <button form="settingForm_{{ $key }}" class="btn btn-sm btn-outline-primary w-100">Save</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
(() => {
  function evaluate(s) {
    const t = s.match(/Length|Width|Height|(?:\d+(?:\.\d*)?|\.\d+)|[()+\-*\/]/gi) || [];
    if (s.replace(/Length|Width|Height|(?:\d+(?:\.\d*)?|\.\d+)|[()+\-*\/]/gi, '').trim() || !t.length) throw Error();
    let i=0; const f=()=>{let x=t[i++]; if(x==='+') return f(); if(x==='-') return -f(); if(x==='('){let v=e();if(t[i++]!==')')throw Error();return v;} if(/^[\d.]+$/.test(x))return Number(x); return ({length:100,width:50,height:20})[x.toLowerCase()] ?? (()=>{throw Error()})();};
    const m=()=>{let v=f();while(t[i]==='*'||t[i]==='/'){let o=t[i++],r=f();if(o==='/'&&r===0)throw Error();v=o==='*'?v*r:v/r;}return v;};
    const e=()=>{let v=m();while(t[i]==='+'||t[i]==='-'){let o=t[i++],r=m();v=o==='+'?v+r:v-r;}return v;};
    let v=e();if(i!==t.length||!Number.isFinite(v))throw Error();return v;
  }
  document.querySelectorAll('.formula-expression').forEach(input=>{const out=input.closest('form').querySelector('.formula-preview');const update=()=>{try{out.textContent=evaluate(input.value);}catch{out.textContent='Invalid formula';}};input.addEventListener('input',update);update();});
})();
</script>
