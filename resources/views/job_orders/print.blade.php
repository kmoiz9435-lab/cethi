<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Custom Clearance Sheet · {{ $order->order_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 18px;
            color: #111827;
            font-size: 12px;
        }
        .no-print {
            max-width: 820px;
            margin: 0 auto 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn {
            display: inline-block;
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
        }
        .btn-primary {
            background: #0f172a;
            border-color: #0f172a;
            color: #fff;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            border: 1.5px solid #111827;
            padding: 20px 24px 22px;
        }
        .sheet-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #111827;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .brand h1 {
            margin: 0;
            font-size: 20px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #0f172a;
        }
        .brand .subtitle {
            margin: 2px 0 0;
            font-size: 13px;
            font-style: italic;
            font-weight: 600;
            color: #334155;
        }
        .phones {
            text-align: right;
            font-size: 11px;
            line-height: 1.45;
            font-weight: 600;
            color: #111827;
            white-space: nowrap;
        }
        .line-row {
            display: flex;
            gap: 14px;
            margin-bottom: 9px;
            align-items: baseline;
        }
        .f {
            display: flex;
            align-items: baseline;
            gap: 5px;
            flex: 1;
            min-width: 0;
        }
        .f.w-40 { flex: 0.8; }
        .f.w-60 { flex: 1.2; }
        .f.w-auto { flex: 0 0 auto; }
        .lbl {
            font-weight: 700;
            white-space: nowrap;
            font-size: 11.5px;
        }
        .val {
            flex: 1;
            border-bottom: 1px solid #111827;
            padding: 0 4px 1px;
            min-height: 16px;
            font-weight: 600;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .val.short {
            flex: 0 0 78px;
            min-width: 68px;
        }
        .two-cols {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-top: 10px;
            border-top: 1.5px solid #111827;
            border-bottom: 1.5px solid #111827;
            padding: 12px 0 8px;
        }
        .col-box {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .col-box.left {
            border-right: 1px solid #94a3b8;
            padding-right: 16px;
        }
        .ctbl {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 11.5px;
        }
        .ctbl th {
            text-align: left;
            padding: 6px 6px;
            border-bottom: 1.5px solid #111827;
            font-weight: 700;
            background: #f8fafc;
        }
        .ctbl td {
            padding: 6px 6px;
            border-bottom: 1px solid #334155;
            height: 25px;
            font-weight: 600;
        }
        .ctbl th.idx, .ctbl td.idx {
            width: 28px;
            text-align: center;
        }
        .footer-rows {
            margin-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 9px;
        }
        .pnl-bar {
            margin-top: 12px;
            border-top: 1.5px solid #111827;
            padding-top: 8px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            font-size: 11.5px;
        }
        .pnl-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
        }
        .pnl-box span { font-weight: 700; color: #334155; }
        .pnl-box b { font-size: 12.5px; color: #0f172a; }
        .pnl-box.profit b { color: #059669; }
        .pnl-box.loss b { color: #dc2626; }
        @page {
            size: A4 portrait;
            margin: 6mm;
        }
        @media print {
            html, body { background: #fff; padding: 0; margin: 0; font-size: 10.5px; }
            .no-print { display: none !important; }
            .sheet {
                border: 1.5px solid #111827;
                max-width: 100%;
                padding: 10px 14px;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .sheet-header { padding-bottom: 5px; margin-bottom: 7px; }
            .brand h1 { font-size: 17px; }
            .brand .subtitle { font-size: 11px; }
            .phones { font-size: 10px; }
            .line-row { margin-bottom: 5px; gap: 10px; }
            .lbl { font-size: 10.2px; }
            .val { min-height: 13px; font-size: 10.5px; }
            .two-cols { gap: 12px; margin-top: 6px; padding: 7px 0 5px; }
            .col-box { gap: 5px; }
            .col-box.left { padding-right: 12px; }
            .ctbl { margin-top: 7px; font-size: 10.2px; }
            .ctbl th { padding: 3px 5px; }
            .ctbl td { padding: 3px 5px; height: 18px; }
            .footer-rows { margin-top: 8px; gap: 5px; }
            .pnl-bar { margin-top: 8px; padding-top: 6px; gap: 8px; }
            .pnl-box { padding: 4px 8px; font-size: 10.5px; }
            .pnl-box b { font-size: 11px; }
        }
    </style>
</head>
<body>
@php
    $dep = $order->deposits->first();
    $tr = $order->transports->first();
    $pe = $order->portEntries->first();
    $portTotal = (float) $order->portEntries->sum('charges');
    $otherExp = (float) $order->expenses->sum('amount');
    $containers = array_values(array_filter(array_map('trim', explode(',', (string) ($order->container_no ?: ($dep?->container_no ?? ''))))));
    $trList = $order->transports->values();
    $rowCount = max(8, count($containers), $trList->count());
@endphp

<div class="no-print">
    <a href="javascript:history.back()" class="btn">← Back</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
</div>

<div class="sheet">
    <div class="sheet-header">
        <div class="brand">
            <h1>MYM ENTERPRISES / SETHI BROTHERS</h1>
            <div class="subtitle">Custom Clearing &amp; Forwarding Agent</div>
        </div>
        <div class="phones">
            Ph: 0346-2008205<br>
            0313-2037937
        </div>
    </div>

    {{-- Top Section --}}
    <div class="line-row">
        <div class="f w-40"><span class="lbl">File No.</span><span class="val">{{ $order->order_no }}</span></div>
        <div class="f w-60"><span class="lbl">Border Agent</span><span class="val">{{ $order->border_agent ?: '' }}</span></div>
    </div>
    <div class="line-row">
        <div class="f w-40"><span class="lbl">D/o Received on</span><span class="val">{{ ($order->do_status ?? 'pending') === 'received' ? ($order->do_payment_date ? fmt_date($order->do_payment_date) : 'Received') : '' }}</span></div>
        <div class="f w-60"><span class="lbl">Consignee</span><span class="val">{{ $order->consignee_name ?: ($order->customer->name ?? '') }}</span></div>
    </div>
    <div class="line-row">
        <div class="f w-40"><span class="lbl">NOC Valid</span><span class="val"></span></div>
        <div class="f w-60"><span class="lbl">Address</span><span class="val">{{ $order->customer->address ?? '' }}</span></div>
    </div>
    <div class="line-row">
        <div class="f w-40"><span class="lbl">No. of Pkgs</span><span class="val">{{ $order->no_of_packages ?: '' }}</span></div>
        <div class="f"><span class="lbl">Description</span><span class="val">{{ $order->description ?: '' }}</span></div>
        <div class="f w-40"><span class="lbl">Prepaid by</span><span class="val">{{ $order->customer->name ?? '' }}</span></div>
    </div>

    {{-- Two Column Body --}}
    <div class="two-cols">
        <div class="col-box left">
            <div class="f"><span class="lbl">Documents Rece. Dt</span><span class="val">{{ $order->document_received_date ? fmt_date($order->document_received_date) : '' }}</span></div>
            <div class="f"><span class="lbl">Original/Surrender Rece. On</span><span class="val"></span></div>
            <div class="f">
                <span class="lbl">B/L No.</span><span class="val">{{ $order->bl_no ?: '' }}</span>
                <span class="lbl">DT</span><span class="val short">{{ $order->order_date ? fmt_date($order->order_date) : '' }}</span>
            </div>
            <div class="f"><span class="lbl">Shipping Co. Name</span><span class="val">{{ $dep?->shippingLine?->name ?? '' }}</span></div>
            <div class="f">
                <span class="lbl">D/O INV Rs.</span><span class="val">{{ (float)($order->do_payment_amount ?? 0) > 0 ? number_format($order->do_payment_amount, 0) : '' }}</span>
                <span class="lbl">DT</span><span class="val short">{{ $order->do_payment_date ? fmt_date($order->do_payment_date) : '' }}</span>
            </div>
            <div class="f">
                <span class="lbl">Lolo Inv Rs.</span><span class="val"></span>
                <span class="lbl">DT</span><span class="val short"></span>
            </div>
            <div class="f">
                <span class="lbl">S/D Rs.</span><span class="val">{{ $dep && (float)$dep->deposit_amount > 0 ? number_format($dep->deposit_amount, 0) : '' }}</span>
                <span class="lbl">DT</span><span class="val short">{{ $dep?->deposit_date ? fmt_date($dep->deposit_date) : '' }}</span>
            </div>
            <div class="f"><span class="lbl">A/C of</span><span class="val">{{ $dep ? ($dep->paid_by === 'investor' ? ($dep->investor->name ?? 'Investor') : 'Office') : '' }}</span></div>
            <div class="f">
                <span class="lbl">Case Sub</span><span class="val"></span>
                <span class="lbl">DT</span><span class="val short"></span>
            </div>
            <div class="f">
                <span class="lbl">Detention Amount Rs.</span><span class="val">{{ $dep && (float)($dep->detention_amount ?? 0) > 0 ? number_format($dep->detention_amount, 0) : '' }}</span>
                <span class="lbl">DT</span><span class="val short"></span>
            </div>
            <div class="f"><span class="lbl">Free Days</span><span class="val">{{ $order->free_days ?: '' }}</span></div>
            <div class="f">
                <span class="lbl">Rece Refund Rs.</span><span class="val">{{ $dep && (float)($dep->refund_amount ?? 0) > 0 ? number_format($dep->refund_amount, 0) : '' }}</span>
                <span class="lbl">DT</span><span class="val short">{{ $dep?->refund_date ? fmt_date($dep->refund_date) : '' }}</span>
            </div>
            <div class="f"><span class="lbl">Carrier</span><span class="val">{{ $tr?->transport_name ?? '' }}</span></div>
        </div>

        <div class="col-box">
            <div class="f">
                <span class="lbl">Vessel Name</span><span class="val">{{ $order->vessel_name ?: '' }}</span>
                <span class="lbl">ETA Dt</span><span class="val short">{{ $order->vessel_eta ? fmt_date($order->vessel_eta) : '' }}</span>
            </div>
            <div class="f">
                <span class="lbl">IGM#</span><span class="val">{{ $order->igm_no ?: '' }}</span>
                <span class="lbl">Dt</span><span class="val short">{{ $order->release_order_date ? fmt_date($order->release_order_date) : '' }}</span>
            </div>
            <div class="f">
                <span class="lbl">Index #</span><span class="val">{{ $order->index_no ?: '' }}</span>
                <span class="lbl">Arrival</span><span class="val short">{{ $order->vessel_eta ? fmt_date($order->vessel_eta) : '' }}</span>
            </div>
            <div class="f">
                <span class="lbl">ATTI No</span><span class="val">{{ $order->gd_no ?: '' }}</span>
                <span class="lbl">Dt</span><span class="val short">{{ $order->gd_date ? fmt_date($order->gd_date) : '' }}</span>
            </div>
            <div class="f"><span class="lbl">Insurance Co.</span><span class="val">{{ $order->insurance_company ?: '' }}</span></div>
            <div class="f">
                <span class="lbl">INSS Amount Rs.</span><span class="val">{{ (float)($order->insurance_commission_amount ?? 0) > 0 ? number_format($order->insurance_commission_amount, 0) : '' }}</span>
                <span class="lbl">Dt</span><span class="val short"></span>
            </div>
            <div class="f">
                <span class="lbl">Port Inv Rs.</span><span class="val">{{ $portTotal > 0 ? number_format($portTotal, 0) : '' }}</span>
                <span class="lbl">Dt</span><span class="val short">{{ $pe?->entry_date ? fmt_date($pe->entry_date) : '' }}</span>
            </div>
            <div class="f"><span class="lbl">Over Weight</span><span class="val">{{ $order->gd_weight ?: '' }}</span></div>
            <div class="f"><span class="lbl">Exa Exp:</span><span class="val">{{ (float)($order->custom_expense ?? 0) > 0 ? number_format($order->custom_expense, 0) : '' }}</span></div>
            <div class="f"><span class="lbl">Labour Exp</span><span class="val"></span></div>
            <div class="f"><span class="lbl">Other Exp</span><span class="val">{{ $otherExp > 0 ? number_format($otherExp, 0) : '' }}</span></div>
            <div class="f"><span class="lbl">Documents Req</span><span class="val"></span></div>
        </div>
    </div>

    {{-- Containers Table --}}
    <table class="ctbl">
        <thead>
            <tr>
                <th class="idx">#</th>
                <th>Containers No.</th>
                <th>Vehicle</th>
                <th>Driver/Mob</th>
                <th>CY/Date</th>
                <th>R/Date</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < $rowCount; $i++)
                @php
                    $rowTr = $trList->get($i);
                    $cNo = $containers[$i] ?? '';
                    $veh = $rowTr?->vehicle?->vehicle_no ?? '';
                    $drv = '';
                    if ($rowTr) {
                        $drvName = ($rowTr->driver_name && $rowTr->driver_name !== 'TBD') ? $rowTr->driver_name : '';
                        $drv = trim($drvName . ($rowTr->driver_phone ? ' / ' . $rowTr->driver_phone : ''));
                    }
                    $cyDate = $rowTr?->trip_date ? fmt_date($rowTr->trip_date) : '';
                    $rDate = $dep?->empty_return_date ? fmt_date($dep->empty_return_date) : ($order->return_date ? fmt_date($order->return_date) : '');
                @endphp
                <tr>
                    <td class="idx">{{ $i + 1 }}</td>
                    <td>{{ $cNo }}</td>
                    <td>{{ $veh }}</td>
                    <td>{{ $drv }}</td>
                    <td>{{ $cyDate }}</td>
                    <td>{{ $rDate }}</td>
                </tr>
            @endfor
        </tbody>
    </table>

    {{-- Footer --}}
    @php
        $pnlTotal = (float) ($order->total_amount ?? 0);
        $pnlCost = (float) $order->totalCost();
        $pnlNet = (float) $order->profit();
    @endphp
    <div class="footer-rows">
        <div class="line-row">
            <div class="f"><span class="lbl">DOC Date:</span><span class="val">{{ $order->document_received_date ? fmt_date($order->document_received_date) : '' }}</span></div>
            <div class="f"><span class="lbl">CBC Date:</span><span class="val"></span></div>
        </div>
        <div class="line-row">
            <div class="f w-40"><span class="lbl">Bill No.</span><span class="val">{{ $order->order_no }}</span></div>
            <div class="f w-40"><span class="lbl">Dt:</span><span class="val">{{ $order->order_date ? fmt_date($order->order_date) : '' }}</span></div>
            <div class="f"></div>
        </div>
    </div>

    <div class="pnl-bar">
        <div class="pnl-box"><span>Total Bill</span><b>{{ pkr($pnlTotal) }}</b></div>
        <div class="pnl-box"><span>Total Cost</span><b>{{ pkr($pnlCost) }}</b></div>
        <div class="pnl-box {{ $pnlNet >= 0 ? 'profit' : 'loss' }}">
            <span>{{ $pnlNet >= 0 ? 'Net Profit' : 'Net Loss' }}</span>
            <b>{{ pkr($pnlNet) }}</b>
        </div>
    </div>
</div>
</body>
</html>
