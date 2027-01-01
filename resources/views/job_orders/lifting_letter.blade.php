@extends('layouts.app')

@section('title', 'Vehicle Lifting Letter · ' . $order->order_no)

@section('content')
    @php
        $tr = $order->transports->first();
        $dep = $order->deposits->first();
        $saved = is_array($order->lifting_letter_data) ? $order->lifting_letter_data : [];

        $containersRaw = array_values(array_filter(array_map('trim', explode(',', (string) ($order->container_no ?: ($dep?->container_no ?? ''))))));
        if (empty($containersRaw)) {
            $containersRaw = [''];
        }
        $savedRows = $saved['containers'] ?? [];
        $rows = [];
        $rowCount = max(count($containersRaw), count($savedRows));
        for ($i = 0; $i < $rowCount; $i++) {
            $rows[] = [
                'container_no' => $savedRows[$i]['container_no'] ?? ($containersRaw[$i] ?? ''),
                'net_weight' => $savedRows[$i]['net_weight'] ?? '',
                'gross_weight' => $savedRows[$i]['gross_weight'] ?? '',
                'way_type' => $savedRows[$i]['way_type'] ?? ($i === 0 ? 'TWOWAY' : ''),
                'destination' => $savedRows[$i]['destination'] ?? ($i === 0 ? ($tr?->to_location ?: '') : ''),
                'charges' => $savedRows[$i]['charges'] ?? ($i === 0 && (float) ($tr?->fare_amount ?? 0) > 0 ? number_format((float) $tr->fare_amount, 0) : ''),
            ];
        }

        $defaultSubject = 'Request for lifting of ' . ($order->no_of_packages ?: (count($containersRaw) . 'X' . ($order->size ?: '20ft')))
            . ' Container from ' . ($tr?->from_location ?: 'KICT') . ' to ' . ($tr?->to_location ?: '250-GABD');
        $defaultGd = trim(($order->gd_no ?: '') . ($order->gd_date ? '   ' . \Illuminate\Support\Carbon::parse($order->gd_date)->format('d/m/Y') : ''));
        $defaultDate = $saved['letter_date'] ?? now()->format('d/m/Y');
    @endphp

    <style>
        .ll-bar { max-width: 860px; margin: 0 auto 12px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
        .ll-sheet {
            max-width: 860px;
            margin: 0 auto;
            background: #fff;
            border: 1.5px solid #111827;
            padding: 26px 32px 28px;
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            font-size: 13px;
            line-height: 1.45;
        }
        .ll-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 18px; }
        .ll-brand { font-size: 26px; font-weight: 900; font-style: italic; letter-spacing: 1px; line-height: 1.15; }
        .ll-chal { font-size: 12px; font-weight: 700; line-height: 1.45; text-align: left; }
        .ll-chal .chal-no { font-size: 15px; font-weight: 900; font-style: italic; text-decoration: underline; margin-bottom: 2px; }
        .ll-meta-row { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 10px; gap: 12px; }
        .ll-input {
            border: none;
            border-bottom: 1px solid #94a3b8;
            background: transparent;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            padding: 1px 4px;
            outline: none;
        }
        .ll-input:focus { border-bottom-color: #0f766e; background: #f8fafc; }
        .ll-grid { display: grid; grid-template-columns: 220px 1fr; row-gap: 4px; column-gap: 10px; margin: 10px 0 14px; align-items: baseline; }
        .ll-grid label { font-weight: 700; margin: 0; font-size: 12.5px; }
        .ll-grid .ll-input { width: 100%; max-width: 440px; }
        .ll-tbl { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 12.5px; }
        .ll-tbl th, .ll-tbl td { border: 1px solid #111827; padding: 5px 6px; vertical-align: middle; }
        .ll-tbl th { background: #f8fafc; font-weight: 700; text-align: left; }
        .ll-tbl td input {
            width: 100%;
            border: none;
            background: transparent;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            color: #0f172a;
            padding: 1px 2px;
            outline: none;
        }
        .ll-tbl td input:focus { background: #f0fdfa; }
        .ll-attach-box {
            max-width: 860px;
            margin: 0 auto 14px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 12px 16px;
        }
        .ll-attach-list { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .ll-attach-card {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 12px;
        }
        .ll-attach-thumb {
            width: 38px;
            height: 38px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #fff;
        }
        .ll-attach-badge {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            background: #fee2e2;
            color: #b91c1c;
            font-weight: 800;
            font-size: 10px;
            text-transform: uppercase;
        }
        .ll-attach-print { display: none; }
        .ll-attach-print img { max-width: 100%; max-height: 255mm; object-fit: contain; display: block; margin: 0 auto; }
        @page { size: A4 portrait; margin: 8mm; }
        @media print {
            .top-nav, .topbar, .no-print, .ll-bar, .ll-attach-box { display: none !important; }
            .main, .content { margin: 0 !important; padding: 0 !important; }
            body { background: #fff !important; }
            .ll-sheet { border: none; max-width: 100%; padding: 8px 12px; font-size: 12px; }
            .ll-input { border-bottom: 1px solid #111827; }
            .ll-sheet input::placeholder { color: transparent !important; }
            .ll-attach-print { display: block !important; page-break-before: always; break-before: page; text-align: center; }
        }
    </style>

    @php $attachments = is_array($saved['attachments'] ?? null) ? $saved['attachments'] : []; @endphp

    <form method="POST" action="{{ route('job-orders.lifting-letter.save', $order) }}" enctype="multipart/form-data">
        @csrf

        <div class="ll-bar no-print">
            <div style="display:flex;gap:8px;align-items:center;">
                <a href="{{ route('job-orders.show', $order) }}" class="btn btn-outline">← Back to {{ $order->order_no }}</a>
            </div>
            <div style="display:flex;gap:8px;">
                @if(auth()->user()->canEdit())
                    <button type="submit" class="btn btn-primary">Save Letter</button>
                @endif
                <button type="button" class="btn btn-dark" onclick="window.print()">Print / Save as PDF</button>
            </div>
        </div>

        <div class="ll-attach-box no-print">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                <div>
                    <strong style="font-size:13px;">Attach Documents (CNIC Copy, Invoice, Packing List, etc.)</strong>
                    <div class="muted small">Images print PDF mein automatically saath attach hongi; PDF/Docs download ke liye save rahengi.</div>
                </div>
                @if(auth()->user()->canEdit())
                    <div style="display:flex;gap:8px;align-items:center;">
                        <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" style="font-size:12px;">
                        <button type="submit" class="btn btn-outline btn-sm">Upload &amp; Save</button>
                    </div>
                @endif
            </div>
            @if(count($attachments))
                <div class="ll-attach-list">
                    @foreach($attachments as $aIdx => $att)
                        @php
                            $isImg = str_starts_with((string) ($att['mime'] ?? ''), 'image/');
                            $ext = strtoupper(pathinfo((string) ($att['name'] ?? ''), PATHINFO_EXTENSION) ?: 'FILE');
                            $attUrl = route('job-orders.lifting-letter.attachment', [$order, $aIdx]);
                        @endphp
                        <div class="ll-attach-card">
                            @if($isImg)
                                <a href="{{ $attUrl }}" target="_blank"><img class="ll-attach-thumb" src="{{ $attUrl }}" alt="{{ $att['name'] }}"></a>
                            @else
                                <a href="{{ $attUrl }}" target="_blank" class="ll-attach-badge">{{ $ext }}</a>
                            @endif
                            <a class="link" href="{{ $attUrl }}" target="_blank" style="max-width:170px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $att['name'] }}</a>
                            @if(auth()->user()->canEdit())
                                <button type="submit" form="del-att-{{ $aIdx }}" class="btn btn-danger btn-sm" style="padding:1px 6px;font-size:11px;" onclick="return confirm('Attachment delete karni hai?')">&times;</button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="ll-sheet">
            <div class="ll-head">
                <div class="ll-brand">SETHI<br>BROTHERS</div>
                <div class="ll-chal">
                    <div class="chal-no">C.H.A.L. NO. 2343</div>
                    ROOM # 10, 1<sup>ST</sup> FLOOR, PURI HOUSE<br>
                    WEST WHARF ROAD, KARACHI<br>
                    TEL: 0313-2570316
                </div>
            </div>

            <div class="ll-meta-row">
                <div><strong>Ref:</strong> <input type="text" class="ll-input" name="letter[ref_no]" value="{{ $saved['ref_no'] ?? ('AT/' . str_pad((string) $order->id, 3, '0', STR_PAD_LEFT) . '/' . now()->year) }}" style="width:160px;"></div>
                <div><strong>Date:</strong> <input type="text" class="ll-input" name="letter[letter_date]" value="{{ $defaultDate }}" style="width:120px;text-align:right;"></div>
            </div>

            <div style="margin-bottom:8px;">
                <strong>To</strong><br>
                <strong>M/s</strong> <input type="text" class="ll-input" name="letter[to_party]" value="{{ $saved['to_party'] ?? ($tr?->transport_name ?: '') }}" placeholder="Transporter Name" style="width:320px;"><br>
                <input type="text" class="ll-input" name="letter[to_city]" value="{{ $saved['to_city'] ?? 'Karachi.' }}" style="width:200px;">
            </div>

            <div style="margin:10px 0;">
                <strong>Subject:</strong>
                <input type="text" class="ll-input" name="letter[subject]" value="{{ $saved['subject'] ?? $defaultSubject }}" style="width:82%;text-decoration:underline;">
            </div>

            <p style="margin:8px 0;">Respected Sir,</p>
            <p style="margin:6px 0 10px;">Kindly supply vehicles as detail given below.</p>

            <div class="ll-grid">
                <label>Representative Name:</label>
                <input type="text" class="ll-input" name="letter[rep_name]" value="{{ $saved['rep_name'] ?? 'QAMAR ABBAS' }}">

                <label>Representative CNIC#:</label>
                <input type="text" class="ll-input" name="letter[rep_cnic]" value="{{ $saved['rep_cnic'] ?? '38404-6007326-1 (also attach CNIC copy)' }}">

                <label>E-mail Address:</label>
                <input type="text" class="ll-input" name="letter[rep_email]" value="{{ $saved['rep_email'] ?? 'qamarkalera@hotmail.com' }}">

                <label>G.D # &amp; Date :</label>
                <input type="text" class="ll-input" name="letter[gd_and_date]" value="{{ $saved['gd_and_date'] ?? $defaultGd }}">

                <label>IGM #:</label>
                <input type="text" class="ll-input" name="letter[igm_no]" value="{{ $saved['igm_no'] ?? ($order->igm_no ?: '') }}">

                <label>Index #:</label>
                <input type="text" class="ll-input" name="letter[index_no]" value="{{ $saved['index_no'] ?? ($order->index_no ?: '') }}">

                <label>Bill of Lading#:</label>
                <input type="text" class="ll-input" name="letter[bl_no]" value="{{ $saved['bl_no'] ?? ($order->bl_no ?: '') }}">

                <label>Commodity:</label>
                <input type="text" class="ll-input" name="letter[commodity]" value="{{ $saved['commodity'] ?? ($order->description ?: ($order->commodity ?: '')) }}">

                <label>Vehicle Require on (Date)</label>
                <input type="text" class="ll-input" name="letter[vehicle_require_date]" value="{{ $saved['vehicle_require_date'] ?? ($tr?->trip_date ? \Illuminate\Support\Carbon::parse($tr->trip_date)->format('d/m/Y') : '') }}">

                <label>Loading Point:</label>
                <input type="text" class="ll-input" name="letter[loading_point]" value="{{ $saved['loading_point'] ?? ($tr?->from_location ?: 'KICT') }}">

                <label>Loading Supervisor Name:</label>
                <input type="text" class="ll-input" name="letter[supervisor_name]" value="{{ $saved['supervisor_name'] ?? 'M NASIR.' }}">

                <label>Loading Sup Cell #:</label>
                <input type="text" class="ll-input" name="letter[supervisor_phone]" value="{{ $saved['supervisor_phone'] ?? '0316-2650551' }}">

                <label>Border Agent:</label>
                <input type="text" class="ll-input" name="letter[border_agent]" value="{{ $saved['border_agent'] ?? ($order->border_agent ?: '') }}">

                <label>Border Agent Contact #:</label>
                <input type="text" class="ll-input" name="letter[border_agent_contact]" value="{{ $saved['border_agent_contact'] ?? '' }}" placeholder="Name &amp; Phone">

                <label>(Land Line number)</label>
                <input type="text" class="ll-input" name="letter[landline]" value="{{ $saved['landline'] ?? '' }}">
            </div>

            <table class="ll-tbl">
                <thead>
                <tr>
                    <th style="width:42px;">S.No</th>
                    <th>Container No</th>
                    <th>Net Weight</th>
                    <th>Gross Weight</th>
                    <th style="width:92px;">One Way/<br>Two Way</th>
                    <th>Destination</th>
                    <th>Transportation<br>Charges</th>
                </tr>
                </thead>
                <tbody>
                @foreach($rows as $idx => $r)
                    <tr>
                        <td style="text-align:center;font-weight:700;">{{ $idx + 1 }}</td>
                        <td><input type="text" name="letter[containers][{{ $idx }}][container_no]" value="{{ $r['container_no'] }}"></td>
                        <td><input type="text" name="letter[containers][{{ $idx }}][net_weight]" value="{{ $r['net_weight'] }}" placeholder="e.g. 23400.00 KGS."></td>
                        <td><input type="text" name="letter[containers][{{ $idx }}][gross_weight]" value="{{ $r['gross_weight'] }}" placeholder="e.g. 25175.75 KGS."></td>
                        <td><input type="text" name="letter[containers][{{ $idx }}][way_type]" value="{{ $r['way_type'] }}"></td>
                        <td><input type="text" name="letter[containers][{{ $idx }}][destination]" value="{{ $r['destination'] }}"></td>
                        <td><input type="text" name="letter[containers][{{ $idx }}][charges]" value="{{ $r['charges'] }}"></td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="4" style="font-weight:700;">Payment Vide Cheque Number &amp; Date</td>
                    <td colspan="3"><input type="text" name="letter[cheque_info]" value="{{ $saved['cheque_info'] ?? '' }}" placeholder="Cheque No. &amp; Date"></td>
                </tr>
                </tbody>
            </table>

            <div style="margin-top:18px;">
                <div>Thanking You,</div>
                <div style="margin-top:16px;font-weight:900;">For: SETHI BROTHERS</div>
            </div>
        </div>

        @foreach($attachments as $aIdx => $att)
            @if(str_starts_with((string) ($att['mime'] ?? ''), 'image/'))
                <div class="ll-attach-print">
                    <div class="no-print muted small" style="margin-bottom:6px;text-align:left;">Attached: {{ $att['name'] }}</div>
                    <img src="{{ route('job-orders.lifting-letter.attachment', [$order, $aIdx]) }}" alt="{{ $att['name'] }}">
                </div>
            @endif
        @endforeach
    </form>

    @foreach($attachments as $aIdx => $att)
        <form id="del-att-{{ $aIdx }}" method="POST" action="{{ route('job-orders.lifting-letter.delete-attachment', $order) }}" style="display:none;">
            @csrf
            @method('DELETE')
            <input type="hidden" name="index" value="{{ $aIdx }}">
        </form>
    @endforeach
@endsection
