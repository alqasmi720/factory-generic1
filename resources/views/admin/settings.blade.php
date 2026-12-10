<div class="heading">
    <div>
        <h1>System Settings</h1>
        <p>Configure factory details, documents, and employee attendance modes.</p>
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-12" id="company-settings">
        <div class="card p-4">
            @php
                $settingValue = fn ($key, $fallback = '') => optional($settings->firstWhere('key', $key))->value ?? $fallback;
            @endphp
            <h2 class="section-title"><i class="bi bi-buildings me-2 text-primary"></i>Company settings</h2>
            <p class="section-sub">Branding, contact details, currency, and invoice numbering used by the app.</p>
            <form method="post" action="{{ route('settings.company.save') }}" class="row g-3 mt-1">
                @csrf
                <div class="col-md-4"><label class="form-label">Company name *</label><input class="form-control" name="company_name" value="{{ old('company_name', $settingValue('company_name', $settingValue('factory_name', 'Generic Business'))) }}" required maxlength="160"></div>
                <div class="col-md-4"><label class="form-label">Tagline</label><input class="form-control" name="tagline" value="{{ old('tagline', $settingValue('tagline', 'Business Management')) }}" maxlength="160"></div>
                <div class="col-md-4"><label class="form-label">Timezone *</label><input class="form-control" name="timezone" value="{{ old('timezone', $settingValue('timezone', config('app.timezone'))) }}" required maxlength="80"></div>
                <div class="col-md-6"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2" maxlength="2000">{{ old('address', $settingValue('address', $settingValue('factory_address'))) }}</textarea></div>
                <div class="col-md-3"><label class="form-label">Phone numbers</label><input class="form-control" name="phone_numbers" value="{{ old('phone_numbers', $settingValue('phone_numbers', $settingValue('factory_phone'))) }}" maxlength="300"></div>
                <div class="col-md-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email', $settingValue('email')) }}" maxlength="160"></div>
                <div class="col-md-2"><label class="form-label">Currency symbol</label><input class="form-control" name="currency_symbol" value="{{ old('currency_symbol', $settingValue('currency_symbol')) }}" maxlength="12"></div>
                <div class="col-md-2"><label class="form-label">Currency code *</label><input class="form-control" name="currency_code" value="{{ old('currency_code', $settingValue('currency_code', $settingValue('currency', 'USD'))) }}" required maxlength="12"></div>
                <div class="col-md-2"><label class="form-label">Invoice prefix *</label><input class="form-control" name="invoice_number_prefix" value="{{ old('invoice_number_prefix', $settingValue('invoice_number_prefix', 'INV')) }}" required maxlength="20"></div>
                <div class="col-md-3"><label class="form-label">Invoice format *</label><input class="form-control" name="invoice_number_format" value="{{ old('invoice_number_format', $settingValue('invoice_number_format', '{PREFIX}-{YYYY}-{NUMBER}')) }}" required maxlength="80"></div>
                <div class="col-md-3"><label class="form-label">Default units</label><input class="form-control" name="default_units" value="{{ old('default_units', $settingValue('default_units', 'pcs')) }}" maxlength="200"></div>
                <div class="col-md-6"><label class="form-label">Footer text</label><input class="form-control" name="footer_text" value="{{ old('footer_text', $settingValue('footer_text', 'Thank you')) }}" maxlength="1000"></div>
                <div class="col-md-6"><label class="form-label">Customer-facing wording *</label><input class="form-control" name="customer_wording" value="{{ old('customer_wording', $settingValue('customer_wording', 'Customer')) }}" required maxlength="40"></div>
                <div class="col-12 text-end"><button class="btn btn-primary">Save company settings</button></div>
            </form>
            <hr>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                @if($settingValue('company_logo'))
                    <img src="{{ asset($settingValue('company_logo')) }}" alt="Company logo" style="max-height:72px;max-width:180px;object-fit:contain">
                @else
                    <span class="text-secondary">No company logo uploaded.</span>
                @endif
                <form method="post" action="{{ route('settings.company.logo') }}" enctype="multipart/form-data" class="d-flex gap-2 align-items-center">
                    @csrf
                    <input class="form-control" type="file" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg" required>
                    <button class="btn btn-outline-primary text-nowrap">Upload logo</button>
                </form>
                @if($settingValue('company_logo'))
                    <form method="post" action="{{ route('settings.company.logo.remove') }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger">Remove logo</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    <div class="col-12" id="core-order-fields">
        <div class="card p-4">
            <h2 class="section-title">Core order fields</h2>
            <p class="section-sub">Core fields cannot be deleted because totals and payment logic depend on them.</p>
            <form method="post" action="{{ route('settings.order-core-fields.save') }}" class="row g-3">
                @csrf
                @foreach($coreFieldDefinitions as $index => $field)
                    <input type="hidden" name="fields[{{ $index }}][key]" value="{{ $field->key }}">
                    <div class="col-md-3"><label class="form-label">{{ ucfirst(str_replace('_', ' ', $field->key)) }} label</label><input class="form-control" name="fields[{{ $index }}][label]" value="{{ $field->label }}" maxlength="120" required></div>
                    <div class="col-md-2"><label class="form-label">Second-language label</label><input class="form-control" name="fields[{{ $index }}][label_alt]" value="{{ $field->label_alt }}" maxlength="120"></div>
                    <div class="col-md-3"><label class="form-label">Help text</label><input class="form-control" name="fields[{{ $index }}][help_text]" value="{{ $field->help_text }}" maxlength="1000"></div>
                    <div class="col-md-2"><label class="form-label">Section</label><input class="form-control" name="fields[{{ $index }}][section]" value="{{ $field->section }}" maxlength="80" required></div>
                    <div class="col-md-1"><label class="form-label">Width</label><select class="form-select" name="fields[{{ $index }}][column_width]"><option value="full" @selected($field->column_width==='full')>Full</option><option value="half" @selected($field->column_width==='half')>Half</option><option value="third" @selected($field->column_width==='third')>Third</option></select></div>
                    <div class="col-md-1"><label class="form-label">Order</label><input class="form-control" type="number" name="fields[{{ $index }}][sort_order]" value="{{ $field->sort_order }}" min="0" required></div>
                @endforeach
                <div class="border rounded-3 p-3 mt-4" id="order-field-preview">
                    <h3 class="section-title mb-2">Live preview</h3>
                    <p class="section-sub mb-3">This preview shows the currently active order fields.</p>
                    <div class="row g-3" id="order-field-preview-grid">
                        @foreach($fieldDefinitions->where('scope','order')->where('is_active',true)->where('show_on_form',true)->sortBy('sort_order') as $field)
                            <div class="{{ $field->column_width === 'half' ? 'col-md-6' : ($field->column_width === 'third' ? 'col-md-4' : 'col-12') }}">
                                <label class="form-label">{{ $field->label }}{{ $field->required ? ' *' : '' }}</label>
                                @if($field->label_alt)<span class="small text-secondary d-block" dir="rtl">{{ $field->label_alt }}</span>@endif
                                <input class="form-control" placeholder="{{ $field->placeholder }}" disabled value="{{ $field->default_value }}">
                                @if($field->help_text)<small class="text-secondary">{{ $field->help_text }}</small>@endif
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-12 text-end"><button class="btn btn-primary">Save core fields</button></div>
            </form>
        </div>
    </div>
    <div class="col-12" id="order-form-fields">
        <div class="card p-4">
            <h2 class="section-title">Order form fields</h2>
            <p class="section-sub">Add optional order or item fields. Choice options go one per line. Hidden fields keep their saved values.</p>
            <ul class="nav nav-pills mb-3" role="tablist">
                <li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="pill" data-bs-target="#order-custom-fields" role="tab">Order fields</button></li>
                <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="pill" data-bs-target="#item-custom-fields" role="tab">Item fields</button></li>
            </ul>
            <form method="post" action="{{ route('settings.order-fields.save') }}" class="row g-3 mb-4">@csrf
                <div class="col-md-2"><label class="form-label">Applies to</label><select name="scope" class="form-select"><option value="order">Order</option><option value="order_item">Each item</option></select></div>
                <div class="col-md-2"><label class="form-label">Field key</label><input name="key" class="form-control" pattern="[A-Za-z0-9_-]+" required maxlength="80"></div>
                <div class="col-md-2"><label class="form-label">Label</label><input name="label" class="form-control" required maxlength="120"></div>
                <div class="col-md-2"><label class="form-label">Second-language label</label><input name="label_alt" class="form-control" maxlength="120"></div>
                <div class="col-md-2"><label class="form-label">Type</label><select name="type" class="form-select">@foreach(['text','textarea','number','decimal','currency','dropdown','multi-select','radio','checkbox','date','email','phone'] as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label">Section</label><input name="section" class="form-control" maxlength="80"></div>
                <div class="col-md-3"><label class="form-label">Help text</label><input name="help_text" class="form-control" maxlength="1000"></div>
                <div class="col-md-3"><label class="form-label">Placeholder</label><input name="placeholder" class="form-control" maxlength="160"></div>
                <div class="col-md-2"><label class="form-label">Default value</label><input name="default_value" class="form-control" maxlength="1000"></div>
                <div class="col-md-2"><label class="form-label">Minimum</label><input name="min" type="number" step="any" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">Maximum</label><input name="max" type="number" step="any" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">Maximum length</label><input name="max_length" type="number" min="1" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Choice options (one per line)</label><textarea name="options" class="form-control" rows="2"></textarea></div>
                <div class="col-md-2"><label class="form-label">Width</label><select name="column_width" class="form-select"><option>full</option><option>half</option><option>third</option></select></div>
                <div class="col-md-2"><label class="form-label">Order</label><input name="sort_order" type="number" class="form-control" value="0" min="0"></div>
                <div class="col-12 d-flex flex-wrap gap-3 align-items-center"><label><input type="checkbox" name="required" value="1"> Required</label><label><input type="checkbox" name="show_on_form" value="1" checked> Form</label>@foreach(['show_on_list'=>'List','show_on_invoice'=>'Invoice','show_in_statements'=>'Statements','show_in_reports'=>'Reports','show_in_export'=>'Export'] as $flag=>$label)<label><input type="checkbox" name="{{ $flag }}" value="1"> {{ $label }}</label>@endforeach<button class="btn btn-primary ms-auto">Add field</button></div>
            </form>
            @foreach(['order' => 'order-custom-fields', 'order_item' => 'item-custom-fields'] as $scope => $tabId)
                <div class="tab-pane fade {{ $scope === 'order' ? 'show active' : '' }}" id="{{ $tabId }}" role="tabpanel">
                    <div class="table-wrap"><table class="table"><thead><tr><th>Field</th><th>Type</th><th>Position</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                        @forelse($fieldDefinitions->where('scope', $scope) as $field)
                            <tr>
                                <td>{{ $field->label }} <small class="text-secondary">{{ $field->key }}</small></td>
                                <td>{{ $field->type }}</td>
                                <td>{{ $field->section ?: 'Main' }} · {{ $field->sort_order }}</td>
                                <td>{{ $field->is_active ? 'Shown' : 'Hidden' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <form method="post" action="{{ route('settings.order-fields.toggle', $field->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $field->is_active ? 'Hide' : 'Show' }}</button></form>
                                        @foreach(['up','down'] as $direction)<form method="post" action="{{ route('settings.order-fields.move', [$field->id,$direction]) }}">@csrf<button class="btn btn-sm btn-outline-secondary" aria-label="Move {{ $direction }}">{{ $direction === 'up' ? '↑' : '↓' }}</button></form>@endforeach
                                        <details>
                                            <summary class="btn btn-sm btn-outline-primary">Edit</summary>
                                            <form method="post" action="{{ route('settings.order-fields.update', $field->id) }}" class="row g-2 p-3 mt-2 border rounded">@csrf
                                                <div class="col-md-3"><label class="form-label">Label</label><input name="label" class="form-control" value="{{ $field->label }}" required></div>
                                                <div class="col-md-3"><label class="form-label">Second-language label</label><input name="label_alt" class="form-control" value="{{ $field->label_alt }}"></div>
                                                <div class="col-md-3"><label class="form-label">Help text</label><input name="help_text" class="form-control" value="{{ $field->help_text }}"></div>
                                                <div class="col-md-3"><label class="form-label">Placeholder</label><input name="placeholder" class="form-control" value="{{ $field->placeholder }}"></div>
                                                <div class="col-md-2"><label class="form-label">Type</label><select name="type" class="form-select">@foreach(['text','textarea','number','decimal','currency','dropdown','multi-select','radio','checkbox','date','email','phone'] as $type)<option value="{{ $type }}" @selected($field->type === $type)>{{ ucfirst($type) }}</option>@endforeach</select></div>
                                                <div class="col-md-3"><label class="form-label">Options</label><textarea name="options" class="form-control" rows="2">{{ implode("\n", json_decode($field->options ?: '[]', true) ?: []) }}</textarea></div>
                                                <div class="col-md-2"><label class="form-label">Default</label><input name="default_value" class="form-control" value="{{ $field->default_value }}"></div>
                                                <div class="col-md-2"><label class="form-label">Section</label><input name="section" class="form-control" value="{{ $field->section }}"></div>
                                                <div class="col-md-1"><label class="form-label">Width</label><select name="column_width" class="form-select"><option value="full" @selected($field->column_width==='full')>Full</option><option value="half" @selected($field->column_width==='half')>Half</option><option value="third" @selected($field->column_width==='third')>Third</option></select></div>
                                                <div class="col-md-2"><label class="form-label">Order</label><input name="sort_order" type="number" class="form-control" value="{{ $field->sort_order }}" min="0"></div>
                                                <div class="col-md-2"><label class="form-label">Minimum</label><input name="min" type="number" step="any" class="form-control" value="{{ $field->min }}"></div>
                                                <div class="col-md-2"><label class="form-label">Maximum</label><input name="max" type="number" step="any" class="form-control" value="{{ $field->max }}"></div>
                                                <div class="col-md-2"><label class="form-label">Max length</label><input name="max_length" type="number" min="1" class="form-control" value="{{ $field->max_length }}"></div>
                                                <div class="col-12 d-flex flex-wrap gap-3"><label><input type="checkbox" name="required" value="1" @checked($field->required)> Required</label><label><input type="checkbox" name="show_on_form" value="1" @checked($field->show_on_form)> Form</label><label><input type="checkbox" name="show_on_list" value="1" @checked($field->show_on_list)> List</label><label><input type="checkbox" name="show_on_invoice" value="1" @checked($field->show_on_invoice)> Invoice</label><label><input type="checkbox" name="show_in_statements" value="1" @checked($field->show_in_statements)> Statements</label><label><input type="checkbox" name="show_in_reports" value="1" @checked($field->show_in_reports)> Reports</label><label><input type="checkbox" name="show_in_export" value="1" @checked($field->show_in_export)> Export</label><button class="btn btn-sm btn-primary ms-auto">Save</button></div>
                                            </form>
                                        </details>
                                        <form method="post" action="{{ route('settings.order-fields.delete', $field->id) }}" onsubmit="return confirm('Delete this field if unused, or hide it if data exists?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary p-3">No {{ $scope === 'order' ? 'order' : 'item' }} fields defined.</td></tr>
                        @endforelse
                    </tbody></table></div>
                </div>
            @endforeach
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
                <div class="col-md-3"><label class="form-label">Custom percentages (one per line)</label><textarea class="form-control" name="custom_distribution_text" rows="2" placeholder="25&#10;75"></textarea></div>
                <div class="col-md-2"><label class="form-label">First installment due</label><select class="form-select" name="first_due_rule"><option value="from_order">On order date</option><option value="after_one_period">After one period</option></select></div>
                <div class="col-12 d-flex gap-3 align-items-center"><label class="form-check-label"><input class="form-check-input" type="checkbox" name="allow_overrides" value="1"> Allow order overrides</label><label class="form-check-label"><input class="form-check-input" type="checkbox" name="active" value="1" checked> Active</label><button class="btn btn-primary ms-auto">Add plan</button></div>
            </form>
            <div class="table-wrap"><table class="table"><thead><tr><th>Plan</th><th>Payments</th><th>Charge</th><th>Down payment</th><th>Frequency</th><th>Status</th><th></th></tr></thead><tbody>
                @forelse($plans as $plan)<tr><td>{{ $plan->name }}</td><td>{{ $plan->duration }}</td><td>{{ $plan->additional_charge_percent }}%</td><td>{{ $plan->down_payment_percent }}%</td><td>{{ $plan->frequency === 'days' ? 'Every '.$plan->interval_days.' days' : ucfirst($plan->frequency) }}</td><td>{{ $plan->active ? 'Active' : 'Inactive' }}</td><td><div class="d-flex gap-1"><details><summary class="btn btn-sm btn-outline-primary">Edit</summary><form method="post" action="{{ route('installment-plans.save') }}" class="p-3 border rounded mt-2">@csrf<input type="hidden" name="id" value="{{ $plan->id }}"><div class="row g-2"><div class="col-md-4"><input class="form-control" name="name" value="{{ $plan->name }}" maxlength="120" required></div><div class="col-md-2"><input class="form-control" name="duration" type="number" min="1" max="120" value="{{ $plan->duration }}" required></div><div class="col-md-3"><input class="form-control" name="additional_charge_percent" type="number" min="0" step="0.01" value="{{ $plan->additional_charge_percent }}" required></div><div class="col-md-3"><input class="form-control" name="down_payment_percent" type="number" min="0" max="100" step="0.01" value="{{ $plan->down_payment_percent }}" required></div><div class="col-md-4"><select class="form-select" name="frequency"><option value="monthly" @selected($plan->frequency==='monthly')>Monthly</option><option value="weekly" @selected($plan->frequency==='weekly')>Weekly</option><option value="days" @selected($plan->frequency==='days')>Every N days</option></select></div><div class="col-md-2"><input class="form-control" name="interval_days" type="number" min="1" value="{{ $plan->interval_days }}"></div><div class="col-md-3"><select class="form-select" name="first_due_rule"><option value="from_order" @selected($plan->first_due_rule==='from_order')>On order date</option><option value="after_one_period" @selected($plan->first_due_rule==='after_one_period')>After one period</option></select></div><div class="col-md-3"><textarea class="form-control" name="custom_distribution_text" rows="2">{{ implode("\n", json_decode($plan->custom_distribution ?: '[]', true) ?: []) }}</textarea></div><div class="col-12 d-flex gap-3"><label><input type="checkbox" name="allow_overrides" value="1" @checked($plan->allow_overrides)> Allow overrides</label><label><input type="checkbox" name="active" value="1" @checked($plan->active)> Active</label><button class="btn btn-sm btn-primary ms-auto">Save plan</button></div></div></form></details><form method="post" action="{{ route('installment-plans.toggle', $plan->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $plan->active ? 'Deactivate' : 'Activate' }}</button></form><form method="post" action="{{ route('installment-plans.delete', $plan->id) }}" onsubmit="return confirm('Delete or deactivate this installment plan?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></div></td></tr>
                @empty<tr><td colspan="7" class="text-center text-secondary p-3">No plans yet.</td></tr>@endforelse
            </tbody></table></div>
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
