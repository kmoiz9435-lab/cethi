@extends('layouts.app')

@section('title', 'Bill - ' . $order->order_no)

@section('content')
    @php
        $b = $order->bill_data ?? [];
        $r = $b['receipt'] ?? [];
        $w = $b['without_receipt'] ?? [];

        if (!isset($r['port_charges']) && $order->portEntries->sum('charges') > 0) {
            $r['port_charges'] = (float) $order->portEntries->sum('charges');
        }
        if (!isset($r['shipping_do']) && (float) ($order->do_payment_amount ?? 0) > 0) {
            $r['shipping_do'] = (float) $order->do_payment_amount;
        }
        if (!isset($r['vehicle_freight']) && $order->transports->sum('fare_amount') > 0) {
            $r['vehicle_freight'] = (float) $order->transports->sum('fare_amount');
        }
        if (!isset($r['insurance']) && (float) ($order->insurance ?? 0) > 0) {
            $r['insurance'] = (float) $order->insurance;
        }
        if (!isset($w['scanning_exam']) && (float) ($order->custom_expense ?? 0) > 0) {
            $w['scanning_exam'] = (float) $order->custom_expense;
        }

        $receiptFields = [
            'token_psw' => 'TOKAN + PSW',
            'port_charges' => 'PORT CHARGES AS PER RECEIPT',
            'shipping_do' => 'SHIPPING LINE D/O CHARGES',
            'lolo' => 'LOLO',
            'insurance' => 'INSURANCE AMOUNT',
            'trakker' => 'TRAKKER TRIP CHARGES',
            'vehicle_freight' => 'VEHICLE FREIGHT',
            'seal' => 'SEAL',
        ];

        $withoutFields = [
            'scanning_exam' => 'SCANNING, EXAMINATION, ASSESSMENT, PORT DC, CUSTOM SEAL, WEBOC COUPON',
            'gate_pass' => 'SHIPPING LINE GATE PASS',
            'border_clearance' => 'BORDER CLEARENCE',
            'crf_expenses' => 'CRF EXPENSES',
            'uzbekistan_id' => 'UZBEKISTAN ID',
            'nlc_riman' => 'NLC RIMAN',
            'service_charges' => 'SERVICE CHARGES 1X40',
            'iran_to_nimroz' => 'FROM IRAN TO NIMROZ',
        ];

        $receiptCustom = $b['receipt_custom'] ?? [];
        $withoutCustom = $b['without_custom'] ?? [];
        $voucherGrandTotal = collect($receiptFields)->keys()->sum(fn ($k) => (float) ($r[$k] ?? 0))
            + collect($withoutFields)->keys()->sum(fn ($k) => (float) ($w[$k] ?? 0))
            + collect($receiptCustom)->sum(fn ($row) => (float) ($row['amount'] ?? 0))
            + collect($withoutCustom)->sum(fn ($row) => (float) ($row['amount'] ?? 0));
    @endphp

    <style>
        @media print {
            .top-header, .top-nav, .no-print { display: none !important; }
            .content { padding: 0 !important; margin: 0 !important; }
            .bill-sheet { box-shadow: none !important; border: 2px solid #000 !important; }
            .bill-input { border: none !important; background: transparent !important; padding: 0 !important; }
        }
        .bill-sheet { background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 24px; max-width: 1100px; margin: 0 auto; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05); }
        .bill-tbl { width: 100%; border-collapse: collapse; font-size: 0.85rem; table-layout: fixed; }
        .bill-tbl th, .bill-tbl td { border: 1px solid #cbd5e1; padding: 7px 10px; vertical-align: middle; }
        .bill-tbl th { background: #f1f5f9; text-align: left; font-weight: 700; color: #0f172a; }
        .bill-input { width: 100%; box-sizing: border-box; border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 10px; font-size: 0.85rem; background: #fff; }
        .bill-amt { text-align: right; font-weight: 600; }
    </style>

    <div class="page-head no-print">
        <div>
            <h2>Bill / Expense Sheet — {{ $order->order_no }}</h2>
            <p>Sethi Brothers format ke mutabiq Receipt aur Without-Receipt expenses darj karke print karein.</p>
        </div>
        <div class="head-actions">
            <button type="button" class="btn btn-outline" id="toggle-exp-summary-btn" title="Quick Expense Summary">
                @include('partials.icon', ['name' => 'eye']) Expense Summary
            </button>
            <a href="{{ route('job-orders.show', $order) }}" class="btn btn-outline">Back</a>
            @if(auth()->user()->canEdit())
                <a href="{{ route('vouchers.create', ['type' => 'receipt', 'job_order_id' => $order->id, 'customer_id' => $order->customer_id, 'party' => $order->customer->name ?? '', 'amount' => $voucherGrandTotal > 0 ? $voucherGrandTotal : null, 'description' => 'Bill settlement against ' . $order->order_no]) }}" class="btn btn-outline">@include('partials.icon', ['name' => 'wallet-in']) Receipt Voucher</a>
                <a href="{{ route('vouchers.create', ['type' => 'payment', 'job_order_id' => $order->id, 'description' => 'Expenses paid against ' . $order->order_no]) }}" class="btn btn-outline">@include('partials.icon', ['name' => 'wallet-out']) Payment Voucher</a>
            @endif
            <button type="button" class="btn btn-dark" onclick="window.print()">@include('partials.icon', ['name' => 'print']) Print Bill</button>
        </div>
    </div>

    @php
        $sumReceipt = collect($receiptFields)->keys()->sum(fn ($k) => (float) ($r[$k] ?? 0))
            + collect($receiptCustom)->sum(fn ($row) => (float) ($row['amount'] ?? 0));
        $sumWithout = collect($withoutFields)->keys()->sum(fn ($k) => (float) ($w[$k] ?? 0))
            + collect($withoutCustom)->sum(fn ($row) => (float) ($row['amount'] ?? 0));
        $linkedExpTotal = (float) $order->expenses->sum('amount');
    @endphp
    <div id="quick-exp-summary" class="card no-print" style="display:none;max-width:1100px;margin:0 auto 14px;border:1px solid #0f766e;">
        <div class="card-head" style="background:#f0fdfa;">
            <div class="card-title">@include('partials.icon', ['name' => 'expenses']) Short Expense Summary — {{ $order->order_no }}</div>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('quick-exp-summary').style.display='none'">Close &times;</button>
        </div>
        <div class="card-body">
            <div class="stat-row" style="margin-bottom:12px;">
                <div class="stat"><div class="label">Receipt Expenses</div><div class="value v-blue">{{ pkr($sumReceipt) }}</div></div>
                <div class="stat"><div class="label">Without Receipt</div><div class="value v-gold">{{ pkr($sumWithout) }}</div></div>
                <div class="stat"><div class="label">Bill Grand Total</div><div class="value v-green">{{ pkr($sumReceipt + $sumWithout) }}</div></div>
                <div class="stat"><div class="label">Recorded Job Expenses</div><div class="value v-red">{{ pkr($linkedExpTotal) }}</div></div>
            </div>
            @if($order->expenses->count())
                <div class="table-wrap">
                    <table class="tbl" style="font-size:12.5px;">
                        <thead><tr><th>Date</th><th>Category</th><th>Description</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                        @foreach($order->expenses as $ex)
                            <tr>
                                <td class="nowrap">{{ fmt_date($ex->expense_date) }}</td>
                                <td class="strong">{{ $ex->category }}</td>
                                <td class="muted">{{ $ex->description ?: '-' }}</td>
                                <td class="text-end num strong">{{ pkr($ex->amount) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    <script>
        document.getElementById('toggle-exp-summary-btn')?.addEventListener('click', function () {
            const box = document.getElementById('quick-exp-summary');
            if (box) box.style.display = box.style.display === 'none' ? 'block' : 'none';
        });
    </script>

    <form method="POST" action="{{ route('job-orders.bill.save', $order) }}">
        @csrf
        <div class="bill-sheet">
            <div style="text-align:center;border-bottom:2px solid #000;padding-bottom:10px;margin-bottom:12px;">
                <h2 style="margin:0;font-size:1.35rem;letter-spacing:0.5px;">{{ strtoupper(setting('company_name', 'SETHI BROTHERS')) }}</h2>
                <div style="font-size:0.82rem;">{{ setting('company_address', 'OFFICE # 10, FIRST FLOOR PURI HOUSE, WEST WHARF ROAD KARACHI') }}</div>
                <div style="font-size:0.82rem;font-weight:600;">MOB: {{ setting('company_phone', '0313-2037937, 0346-2908205') }}</div>
            </div>

            <table class="bill-tbl" style="margin-bottom:12px;">
                <tr>
                    <td style="width:18%;font-weight:700;">OUR REF:</td>
                    <td style="width:32%;"><input class="bill-input" name="bill[our_ref]" value="{{ $b['our_ref'] ?? $order->order_no }}"></td>
                    <td style="width:18%;font-weight:700;">BILL # / DATE:</td>
                    <td style="width:32%;">
                        <div style="display:flex;gap:6px;">
                            <input class="bill-input" style="flex:1;" name="bill[bill_no]" value="{{ $b['bill_no'] ?? $order->order_no }}" placeholder="Bill #">
                            <input class="bill-input" style="flex:1;" type="date" name="bill[bill_date]" value="{{ $b['bill_date'] ?? now()->toDateString() }}">
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="font-weight:700;">MESSERS:</td>
                    <td><input class="bill-input" name="bill[messers]" value="{{ $b['messers'] ?? ($order->customer->name ?? '') }}"></td>
                    <td style="font-weight:700;">ACCOUNT / CONSIGNEE:</td>
                    <td><input class="bill-input" name="bill[account]" value="{{ $b['account'] ?? ($order->consignee_name ?? '') }}"></td>
                </tr>
                <tr>
                    <td style="font-weight:700;">DESCRIPTION:</td>
                    <td><input class="bill-input" name="bill[description]" value="{{ $b['description'] ?? $order->description }}"></td>
                    <td style="font-weight:700;">CONTAINER NO:</td>
                    <td><input class="bill-input" name="bill[container_no]" value="{{ $b['container_no'] ?? $order->container_no }}"></td>
                </tr>
                <tr>
                    <td style="font-weight:700;">MARKA:</td>
                    <td><input class="bill-input" name="bill[marka]" value="{{ $b['marka'] ?? '' }}"></td>
                    <td style="font-weight:700;">VESSEL:</td>
                    <td><input class="bill-input" name="bill[vessel]" value="{{ $b['vessel'] ?? $order->vessel_name }}"></td>
                </tr>
                <tr>
                    <td style="font-weight:700;">IGM #:</td>
                    <td><input class="bill-input" name="bill[igm_no]" value="{{ $b['igm_no'] ?? '' }}"></td>
                    <td style="font-weight:700;">INDEX NO:</td>
                    <td><input class="bill-input" name="bill[index_no]" value="{{ $b['index_no'] ?? '' }}"></td>
                </tr>
            </table>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%, 420px),1fr));gap:16px;align-items:start;">
                <table class="bill-tbl">
                    <thead>
                    <tr>
                        <th colspan="2" style="background:#e2e8f0;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span>RECEIPT EXPENSES</span>
                                <button type="button" class="btn btn-outline btn-sm no-print" id="add-receipt-field" style="padding:2px 8px;font-size:11px;">+ Add Field</button>
                            </div>
                        </th>
                    </tr>
                    </thead>
                    <tbody id="receipt-tbody">
                    @foreach($receiptFields as $key => $label)
                        <tr>
                            <td style="width:66%;font-weight:600;">{{ $label }}</td>
                            <td style="width:34%;"><input type="number" step="0.01" min="0" class="bill-input bill-amt bill-calc" name="bill[receipt][{{ $key }}]" value="{{ $r[$key] ?? '' }}" placeholder="0.00"></td>
                        </tr>
                    @endforeach
                    @foreach($receiptCustom as $idx => $crow)
                        <tr class="custom-bill-row">
                            <td style="width:66%;">
                                <div style="display:flex;gap:4px;align-items:center;">
                                    <input type="text" class="bill-input" name="bill[receipt_custom][{{ $idx }}][label]" value="{{ $crow['label'] ?? '' }}" placeholder="Custom expense name...">
                                    <button type="button" class="btn btn-danger btn-sm no-print" onclick="this.closest('tr').remove();window.billRecalc();" title="Remove">&times;</button>
                                </div>
                            </td>
                            <td style="width:34%;"><input type="number" step="0.01" min="0" class="bill-input bill-amt bill-calc" name="bill[receipt_custom][{{ $idx }}][amount]" value="{{ $crow['amount'] ?? '' }}" placeholder="0.00"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                <table class="bill-tbl">
                    <thead>
                    <tr>
                        <th colspan="2" style="background:#e2e8f0;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span>WITHOUT RECEIPT EXPENSES</span>
                                <button type="button" class="btn btn-outline btn-sm no-print" id="add-without-field" style="padding:2px 8px;font-size:11px;">+ Add Field</button>
                            </div>
                        </th>
                    </tr>
                    </thead>
                    <tbody id="without-tbody">
                    @foreach($withoutFields as $key => $label)
                        <tr>
                            <td style="width:66%;font-weight:600;">{{ $label }}</td>
                            <td style="width:34%;"><input type="number" step="0.01" min="0" class="bill-input bill-amt bill-calc" name="bill[without_receipt][{{ $key }}]" value="{{ $w[$key] ?? '' }}" placeholder="0.00"></td>
                        </tr>
                    @endforeach
                    @foreach($withoutCustom as $idx => $crow)
                        <tr class="custom-bill-row">
                            <td style="width:66%;">
                                <div style="display:flex;gap:4px;align-items:center;">
                                    <input type="text" class="bill-input" name="bill[without_custom][{{ $idx }}][label]" value="{{ $crow['label'] ?? '' }}" placeholder="Custom expense name...">
                                    <button type="button" class="btn btn-danger btn-sm no-print" onclick="this.closest('tr').remove();window.billRecalc();" title="Remove">&times;</button>
                                </div>
                            </td>
                            <td style="width:34%;"><input type="number" step="0.01" min="0" class="bill-input bill-amt bill-calc" name="bill[without_custom][{{ $idx }}][amount]" value="{{ $crow['amount'] ?? '' }}" placeholder="0.00"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <table class="bill-tbl" style="margin-top:12px;">
                <tfoot>
                <tr style="background:#f8fafc;font-size:1.05rem;">
                    <td style="width:66%;font-weight:800;text-align:right;">GRAND TOTAL (RS.)</td>
                    <td style="width:34%;font-weight:800;text-align:right;color:#0f766e;" id="bill-grand-total">{{ number_format((float) ($b['grand_total'] ?? 0), 2) }}</td>
                </tr>
                </tfoot>
            </table>

            @php
                $actualJobCost = $order->totalCost()
                    + (float) ($order->insurance ?? 0)
                    + (float) ($order->duty ?? 0)
                    + (float) $order->deposits->sum('investor_commission_amount');
            @endphp
            <div class="no-print" style="margin-top:12px;padding:12px 16px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div><span style="color:#64748b;font-size:12px;">Customer Bill Total:</span> <b id="pnl-bill-total">{{ pkr((float) ($b['grand_total'] ?? 0)) }}</b></div>
                <div><span style="color:#64748b;font-size:12px;">Actual Job Expenses (incl. Chai/Food/Investor Comm):</span> <b style="color:#dc2626;">{{ pkr($actualJobCost) }}</b></div>
                <div><span style="color:#64748b;font-size:12px;">Net Profit / Loss:</span> <b id="pnl-net-profit" style="font-size:1.05rem;">{{ pkr((float) ($b['grand_total'] ?? 0) - $actualJobCost) }}</b></div>
            </div>

            <div style="margin-top:12px;">
                <label style="font-weight:700;font-size:0.82rem;">REMARKS:</label>
                <input class="bill-input" name="bill[remarks]" value="{{ $b['remarks'] ?? 'DETENTION IS PENDING' }}">
            </div>

            <div class="no-print" style="margin-top:16px;display:flex;justify-content:flex-end;gap:10px;">
                <button type="submit" class="btn btn-primary">Save Bill</button>
            </div>
        </div>
    </form>

    <script>
        (function () {
            const totalEl = document.getElementById('bill-grand-total');
            let rIdx = {{ count($receiptCustom) }};
            let wIdx = {{ count($withoutCustom) }};

            function recalc() {
                let sum = 0;
                document.querySelectorAll('.bill-calc').forEach(i => sum += parseFloat(String(i.value || '0').replace(/,/g, '')) || 0);
                totalEl.textContent = sum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const actualCost = {{ (float) $actualJobCost }};
                const pnlBill = document.getElementById('pnl-bill-total');
                const pnlNet = document.getElementById('pnl-net-profit');
                if (pnlBill) pnlBill.textContent = 'PKR ' + sum.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                if (pnlNet) {
                    const net = sum - actualCost;
                    pnlNet.textContent = 'PKR ' + net.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                    pnlNet.style.color = net >= 0 ? '#059669' : '#dc2626';
                }
            }
            window.billRecalc = recalc;

            document.addEventListener('input', function (e) {
                if (e.target.classList.contains('bill-calc')) recalc();
            });

            function addCustomRow(tbodyId, groupName, idx) {
                const tbody = document.getElementById(tbodyId);
                const tr = document.createElement('tr');
                tr.className = 'custom-bill-row';
                tr.innerHTML = `
                    <td style="width:66%;">
                        <div style="display:flex;gap:4px;align-items:center;">
                            <input type="text" class="bill-input" name="bill[${groupName}][${idx}][label]" placeholder="Custom expense name...">
                            <button type="button" class="btn btn-danger btn-sm no-print" onclick="this.closest('tr').remove();window.billRecalc();" title="Remove">&times;</button>
                        </div>
                    </td>
                    <td style="width:34%;"><input type="number" step="0.01" min="0" class="bill-input bill-amt bill-calc" name="bill[${groupName}][${idx}][amount]" placeholder="0.00"></td>
                `;
                tbody.appendChild(tr);
                tr.querySelector('input[type="text"]')?.focus();
            }

            document.getElementById('add-receipt-field')?.addEventListener('click', () => addCustomRow('receipt-tbody', 'receipt_custom', rIdx++));
            document.getElementById('add-without-field')?.addEventListener('click', () => addCustomRow('without-tbody', 'without_custom', wIdx++));
            recalc();
        })();
    </script>
@endsection
