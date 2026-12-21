<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Salary Payslip — {{ $payroll->payslip_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            background: {{ $isPdf ? '#ffffff' : '#f1f5f9' }};
            color: #111827;
            font-size: 11px;
            line-height: 1.45;
            padding: {{ $isPdf ? '0' : '24px 16px' }};
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn-tool {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #111c38;
        }
        .btn-tool-primary {
            background: #111c38;
            color: #fff;
            border-color: #111c38;
        }
        .slip-sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            {{ $isPdf ? '' : 'box-shadow: 0 10px 30px rgba(17, 28, 56, 0.08); border-radius: 8px;' }}
            overflow: hidden;
        }
        .bank-header {
            background: #111c38;
            color: #ffffff;
            padding: 18px 24px;
            border-bottom: 4px solid #c9a227;
        }
        .bank-header table { width: 100%; border-collapse: collapse; }
        .company-name { font-size: 18px; font-weight: 700; letter-spacing: 0.4px; }
        .company-meta { font-size: 10px; color: #cbd5e1; margin-top: 3px; }
        .slip-title-box { text-align: right; }
        .slip-badge {
            display: inline-block;
            background: #c9a227;
            color: #111c38;
            font-weight: 700;
            font-size: 10px;
            letter-spacing: 1px;
            padding: 3px 10px;
            border-radius: 3px;
            text-transform: uppercase;
        }
        .slip-no { font-size: 12px; font-weight: 700; margin-top: 5px; color: #fff; }
        .slip-period { font-size: 10px; color: #cbd5e1; }

        .slip-body { padding: 20px 24px; }
        .section-heading {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #111c38;
            border-bottom: 1.5px solid #111c38;
            padding-bottom: 4px;
            margin-bottom: 10px;
        }
        .info-grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .info-grid td { padding: 4px 8px; vertical-align: top; border: 1px solid #e2e8f0; }
        .info-label { color: #64748b; font-size: 9.5px; text-transform: uppercase; font-weight: 600; width: 18%; background: #f8fafc; }
        .info-val { color: #0f172a; font-weight: 700; width: 32%; }

        .att-strip { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .att-strip td {
            border: 1px solid #e2e8f0;
            padding: 7px 10px;
            text-align: center;
            background: #f8fafc;
        }
        .att-strip .att-num { font-size: 14px; font-weight: 700; color: #111c38; }
        .att-strip .att-lbl { font-size: 9px; color: #64748b; text-transform: uppercase; }

        .ledger-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .ledger-table th {
            background: #f1f5f9;
            color: #111c38;
            font-size: 10px;
            text-transform: uppercase;
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        .ledger-table td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .net-summary-box {
            border: 2px solid #111c38;
            background: #f8fafc;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 16px;
        }
        .net-summary-box table { width: 100%; border-collapse: collapse; }
        .paid-stamp {
            display: inline-block;
            border: 2px solid #15803d;
            color: #15803d;
            font-weight: 800;
            font-size: 11px;
            letter-spacing: 1.2px;
            padding: 4px 12px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .net-amount-big { font-size: 20px; font-weight: 800; color: #111c38; }
        .words-line { font-size: 10px; color: #334155; margin-top: 6px; border-top: 1px dashed #cbd5e1; padding-top: 6px; }

        .sig-table { width: 100%; border-collapse: collapse; margin-top: 34px; }
        .sig-table td { width: 50%; text-align: center; padding: 0 24px; }
        .sig-line { border-top: 1px solid #334155; padding-top: 6px; font-size: 10px; font-weight: 700; color: #111c38; }
        .sig-sub { font-size: 9px; color: #64748b; }

        .slip-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 10px 24px;
            font-size: 9px;
            color: #64748b;
            text-align: center;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .slip-sheet { box-shadow: none; border: none; border-radius: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
@if(!$isPdf)
<div class="toolbar">
    <button type="button" onclick="window.print()" class="btn-tool btn-tool-primary">Print Payslip</button>
    <a href="{{ route('admin.hr.payroll.payslip-pdf', $payroll->id) }}" class="btn-tool">Download PDF</a>
</div>
@endif

<div class="slip-sheet">
    <!-- Banking Header -->
    <div class="bank-header">
        <table>
            <tr>
                <td>
                    <div class="company-name">{{ $setting?->company_name ?? config('app.name', 'Wood Machinery') }}</div>
                    <div class="company-meta">
                        {{ $setting?->address ?? 'Main Branch Office' }}
                        @if($setting?->phone) &bull; Tel: {{ $setting->phone }} @endif
                        @if($setting?->email) &bull; {{ $setting->email }} @endif
                    </div>
                </td>
                <td class="slip-title-box">
                    <span class="slip-badge">Confidential Salary Payslip</span>
                    <div class="slip-no">{{ $payroll->payslip_no }}</div>
                    <div class="slip-period">Pay Period: <strong>{{ $periodLabel }}</strong></div>
                </td>
            </tr>
        </table>
    </div>

    <div class="slip-body">
        <!-- Employee & Bank Details -->
        <div class="section-heading">Employee &amp; Account Particulars</div>
        <table class="info-grid">
            <tr>
                <td class="info-label">Employee Name</td>
                <td class="info-val">{{ $payroll->employee?->name ?? '-' }}</td>
                <td class="info-label">Employee ID</td>
                <td class="info-val">{{ $payroll->employee?->employee_code ?? '-' }}</td>
            </tr>
            <tr>
                <td class="info-label">Designation</td>
                <td class="info-val">{{ $payroll->employee?->designation ?: 'Staff' }}</td>
                <td class="info-label">Department</td>
                <td class="info-val">{{ $payroll->employee?->department ?: '-' }}</td>
            </tr>
            <tr>
                <td class="info-label">Branch</td>
                <td class="info-val">{{ $payroll->employee?->branch?->name ?? 'Main Branch' }}</td>
                <td class="info-label">Joining Date</td>
                <td class="info-val">{{ $payroll->employee?->joining_date?->format('d M, Y') ?? '-' }}</td>
            </tr>
            <tr>
                <td class="info-label">Bank Name</td>
                <td class="info-val">{{ $payroll->employee?->bank_name ?: 'Cash / Direct' }}</td>
                <td class="info-label">Bank A/C No.</td>
                <td class="info-val">{{ $payroll->employee?->bank_account_no ?: '-' }}</td>
            </tr>
        </table>

        <!-- Attendance Strip -->
        <div class="section-heading">Attendance Summary ({{ $periodLabel }})</div>
        <table class="att-strip">
            <tr>
                <td>
                    <div class="att-num" style="color:#15803d;">{{ (int) $payroll->present_days }}</div>
                    <div class="att-lbl">Present Days</div>
                </td>
                <td>
                    <div class="att-num" style="color:#b45309;">{{ (int) $payroll->late_days }}</div>
                    <div class="att-lbl">Late Days</div>
                </td>
                <td>
                    <div class="att-num" style="color:#b91c1c;">{{ (int) $payroll->absent_days }}</div>
                    <div class="att-lbl">Absent Days</div>
                </td>
                <td>
                    <div class="att-num" style="color:#1d4ed8;">{{ (int) $payroll->leave_days }}</div>
                    <div class="att-lbl">Leave{{ (int) $payroll->unpaid_leave_days > 0 ? ' (Unpaid: ' . (int) $payroll->unpaid_leave_days . ')' : '' }}</div>
                </td>
                <td>
                    <div class="att-num" style="color:#6d28d9;">{{ (int) $payroll->holiday_days }}</div>
                    <div class="att-lbl">Holidays</div>
                </td>
            </tr>
        </table>

        <!-- Earnings vs Deductions -->
        <div class="section-heading">Earnings &amp; Deductions Statement</div>
        <table class="ledger-table">
            <thead>
                <tr>
                    <th style="width: 35%;">Earnings</th>
                    <th class="text-right" style="width: 15%;">Amount (BDT)</th>
                    <th style="width: 35%;">Deductions</th>
                    <th class="text-right" style="width: 15%;">Amount (BDT)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Basic Monthly Salary</td>
                    <td class="text-right"><strong>{{ number_format((float) $payroll->base_salary, 2) }}</strong></td>
                    <td>Salary Deduction {{ $payroll->deduction_note ? '(' . $payroll->deduction_note . ')' : '' }}</td>
                    <td class="text-right"><strong>{{ number_format((float) $payroll->deduction_amount, 2) }}</strong></td>
                </tr>
                <tr>
                    <td>
                        Bonus / Allowance
                        @if(isset($bonuses) && $bonuses->isNotEmpty())
                            <div style="font-size:9px; color:#64748b;">
                                ({{ $bonuses->map(fn($b) => $b->title . ': ৳' . number_format((float)$b->amount, 0))->implode(', ') }})
                            </div>
                        @endif
                    </td>
                    <td class="text-right"><strong>{{ number_format((float) $payroll->bonus_amount, 2) }}</strong></td>
                    <td>
                        Loan Installment Deduction
                        @if(isset($loanInstallments) && $loanInstallments->isNotEmpty())
                            <div style="font-size:9px; color:#64748b;">
                                ({{ $loanInstallments->map(fn($li) => ($li->loan?->loan_no ?? 'Loan') . ' Inst. #' . $li->installment_no . ($li->loan?->total_months ? '/' . $li->loan->total_months : '') . ': ৳' . number_format((float)$li->paid_amount, 2))->implode(', ') }})
                            </div>
                        @endif
                    </td>
                    <td class="text-right"><strong>{{ number_format((float) $payroll->loan_deduction, 2) }}</strong></td>
                </tr>
                <tr style="background:#f8fafc;">
                    <td><strong>Gross Earnings</strong></td>
                    <td class="text-right"><strong>{{ number_format((float) $payroll->base_salary + (float) $payroll->bonus_amount, 2) }}</strong></td>
                    <td><strong>Total Deductions</strong></td>
                    <td class="text-right"><strong>{{ number_format((float) $payroll->deduction_amount + (float) $payroll->loan_deduction, 2) }}</strong></td>
                </tr>
            </tbody>
        </table>

        <!-- Disbursement / Installment History -->
        <div class="section-heading">Disbursement &amp; Installment History</div>
        <table class="ledger-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 16%;">Payment Date</th>
                    <th style="width: 18%;">Type</th>
                    <th style="width: 14%;">Method</th>
                    <th>Reference / Remarks</th>
                    <th class="text-right" style="width: 16%;">Amount (BDT)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payroll->payments as $idx => $pay)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $pay->payment_date?->format('d M, Y') ?? '-' }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', (string) $pay->payment_type)) }}</td>
                    <td>{{ $pay->payment_method ?: 'Cash' }}</td>
                    <td>{{ trim(($pay->reference_no ? 'Ref: ' . $pay->reference_no . ' ' : '') . ($pay->note ?: '')) ?: '-' }}</td>
                    <td class="text-right"><strong>{{ number_format((float) $pay->amount, 2) }}</strong></td>
                </tr>
                @endforeach
                <tr style="background:#f8fafc;">
                    <td colspan="5" class="text-right"><strong>Total Disbursed</strong></td>
                    <td class="text-right"><strong>{{ number_format((float) $payroll->paid_amount, 2) }}</strong></td>
                </tr>
            </tbody>
        </table>

        <!-- Net Paid Box -->
        <div class="net-summary-box">
            <table>
                <tr>
                    <td>
                        <div style="font-size:10px; text-transform:uppercase; color:#64748b; font-weight:700;">Net Salary Paid ({{ $periodLabel }})</div>
                        <div class="net-amount-big">BDT {{ number_format((float) $payroll->net_salary, 2) }}</div>
                    </td>
                    <td class="text-right">
                        <span class="paid-stamp">PAID IN FULL</span>
                        <div style="font-size:9.5px; color:#475569; margin-top:4px;">
                            Settled on: <strong>{{ $payroll->paid_at?->format('d M, Y') ?? date('d M, Y') }}</strong>
                        </div>
                    </td>
                </tr>
            </table>
            <div class="words-line">
                <strong>Amount in Words:</strong> {{ $amountInWords }}
            </div>
        </div>

        <!-- Signatures -->
        <table class="sig-table">
            <tr>
                <td>
                    <div class="sig-line">Employee Signature</div>
                    <div class="sig-sub">{{ $payroll->employee?->name }}</div>
                </td>
                <td>
                    <div class="sig-line">Authorized Signatory</div>
                    <div class="sig-sub">HR &amp; Accounts Department</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="slip-footer">
        This is a computer-generated banking-standard salary statement. Payslip No: {{ $payroll->payslip_no }} &bull; Printed on {{ date('d M Y, h:i A') }}
    </div>
</div>
</body>
</html>
