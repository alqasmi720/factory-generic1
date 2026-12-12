@extends('documents.layout', ['title' => 'Payslip ' . $payroll->payroll_number])

@section('content')
<header class="top">
    <div>
        @if($companyLogoUrl)<img src="{{ $companyLogoUrl }}" alt="" style="max-height:60px;max-width:160px;object-fit:contain;display:block;margin-bottom:8px">@endif
        <div class="brand">{{ $factoryName ?: $companyName }}</div>
        @if($companyTagline)<div class="tagline">{{ $companyTagline }}</div>@endif
        @if($factoryAddress)<div class="muted">{{ $factoryAddress }}</div>@elseif($companyAddress)<div class="muted">{{ $companyAddress }}</div>@endif
        @if($factoryPhone)<div class="muted">{{ $factoryPhone }}</div>@elseif($companyPhone)<div class="muted">{{ $companyPhone }}</div>@endif
        @if($companyEmail)<div class="muted">{{ $companyEmail }}</div>@endif
    </div>
    <div style="text-align:right">
        <h1 style="margin:0; font-size:24px; color:#2459ba">EMPLOYEE PAYSLIP</h1>
        <strong style="font-size:15px">{{ $payroll->payroll_number }}</strong>
        <div class="muted">Generated: {{ \Carbon\Carbon::parse($payroll->created_at)->format('d M Y, h:i A') }}</div>
        <div style="margin-top:4px">
            <span style="display:inline-block; padding:3px 10px; border-radius:100px; font-weight:bold; font-size:11px; {{ $payroll->payment_status === 'Paid' ? 'background:#e4f6ed; color:#18804c;' : 'background:#fff3da; color:#a36b06;' }}">
                {{ strtoupper($payroll->payment_status) }}
            </span>
        </div>
    </div>
</header>

<div class="meta" style="grid-template-columns: 2fr 1fr 1fr;">
    <div>
        <span class="muted">Employee Details</span>
        <strong style="font-size:16px">{{ $payroll->employee->name }}</strong>
        @if($payroll->employee->father_name)
            <span class="muted" style="font-size:12px">S/O, D/O, W/O: {{ $payroll->employee->father_name }}</span><br>
        @endif
        <span><strong>Position:</strong> {{ $payroll->employee->position ?: ($payroll->employee->role ?: 'Factory Staff') }}</span><br>
        <span><strong>Department:</strong> {{ $payroll->employee->department?->name ?: 'General' }}</span><br>
        @if($payroll->employee->phone)
            <span><strong>Phone:</strong> {{ $payroll->employee->phone }}</span>
        @endif
    </div>
    <div>
        <span class="muted">Identification & Pay Type</span>
        <strong>ID: {{ $payroll->employee->employee_code ?: ('EMP-' . $payroll->employee->id) }}</strong>
        @if($payroll->employee->cnic)
            <span class="muted">CNIC: {{ $payroll->employee->cnic }}</span><br>
        @endif
        <span class="muted">Pay Type:</span>
        <strong style="text-transform: capitalize;">{{ $payroll->period_type }}</strong>
    </div>
    <div>
        <span class="muted">Pay Period</span>
        <strong>{{ \Carbon\Carbon::parse($payroll->period_start)->format('d M Y') }}</strong>
        <span class="muted">to</span>
        <strong>{{ \Carbon\Carbon::parse($payroll->period_end)->format('d M Y') }}</strong>
        @if($payroll->paid_at)
            <div style="margin-top:6px;">
                <span class="muted" style="font-size:11px">Paid on:</span>
                <span style="font-size:12px; font-weight:bold">{{ \Carbon\Carbon::parse($payroll->paid_at)->format('d M Y') }}</span>
                <span class="muted" style="font-size:11px">({{ $payroll->payment_method }})</span>
            </div>
        @endif
    </div>
</div>

{{-- Attendance Summary Box --}}
@php($summary = $payroll->attendance_summary ?? [])
<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 16px; margin:16px 0;">
    <span style="font-size:11px; font-weight:bold; text-transform:uppercase; color:#64748b; letter-spacing:0.5px;">Attendance Summary for Pay Period</span>
    <div style="display:flex; justify-content:space-between; margin-top:8px; font-size:13px;">
        <div>Period Length: <strong>{{ $summary['period_days'] ?? '—' }} days</strong></div>
        <div>Present Days: <strong style="color:#16a34a">{{ $summary['present_days'] ?? 0 }} days</strong></div>
        <div>Absent Days: <strong style="color:#dc2626">{{ $summary['absent_days'] ?? 0 }} days</strong></div>
        <div>Total Working Hours: <strong>{{ number_format((float)($summary['total_working_hours'] ?? 0), 1) }} hrs</strong></div>
    </div>
</div>

{{-- Earnings & Deductions Table --}}
<table>
    <thead>
        <tr>
            <th>Description</th>
            <th>Type</th>
            <th class="num">Amount ({{ $currency }})</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>
                <strong>Basic Salary / Standard Pay</strong><br>
                <span class="muted">Agreed {{ $payroll->period_type }} base rate</span>
            </td>
            <td>Earnings</td>
            <td class="num">{{ number_format($payroll->basic_pay, 2) }}</td>
        </tr>
        @if($payroll->bonuses > 0)
            <tr>
                <td>
                    <strong>Bonus / Production Incentive</strong><br>
                    <span class="muted">Additional allowance or overtime bonus</span>
                </td>
                <td style="color:#16a34a">Addition</td>
                <td class="num" style="color:#16a34a">+ {{ number_format($payroll->bonuses, 2) }}</td>
            </tr>
        @endif
        @if($payroll->deductions > 0)
            <tr>
                <td>
                    <strong>Deductions / Advances</strong><br>
                    <span class="muted">Authorized salary advances or agreed deductions</span>
                </td>
                <td style="color:#dc2626">Deduction</td>
                <td class="num" style="color:#dc2626">- {{ number_format($payroll->deductions, 2) }}</td>
            </tr>
        @endif
    </tbody>
</table>

<div class="total">
    <div>
        <span>Gross Earnings</span>
        <strong>{{ $currency }} {{ number_format($payroll->basic_pay + $payroll->bonuses, 2) }}</strong>
    </div>
    <div>
        <span>Total Deductions</span>
        <span style="color:#dc2626">- {{ $currency }} {{ number_format($payroll->deductions, 2) }}</span>
    </div>
    <div class="grand" style="color:#2459ba">
        <span>NET PAYABLE</span>
        <span>{{ $currency }} {{ number_format($payroll->net_pay, 2) }}</span>
    </div>
</div>

@if($payroll->notes)
    <div style="margin-top:16px; font-size:12px;">
        <strong>Notes:</strong> <span class="muted">{{ $payroll->notes }}</span>
    </div>
@endif

<div style="margin-top:60px; display:flex; justify-content:space-between; padding-top:20px;">
    <div style="text-align:center; width:220px;">
        <div style="border-top:1px solid #94a3b8; padding-top:6px; font-size:12px; font-weight:bold; color:#475569">
            Employee Signature
        </div>
        <span class="muted" style="font-size:11px">Received salary in full</span>
    </div>
    <div style="text-align:center; width:220px;">
        <div style="border-top:1px solid #94a3b8; padding-top:6px; font-size:12px; font-weight:bold; color:#475569">
            Authorized Factory Officer
        </div>
        <span class="muted" style="font-size:11px">Factory Management / Accounts</span>
    </div>
</div>
<footer><span>{{ $companyFooter ?: 'Computer generated payslip' }}</span><span>{{ $factoryName ?: $companyName }}</span></footer>
@endsection
