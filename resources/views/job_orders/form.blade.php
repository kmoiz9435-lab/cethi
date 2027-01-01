@extends('layouts.app')

@section('title', $order->exists ? 'Edit Job Order' : 'New Job Order')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $order->exists ? 'Edit Job Order ' . $order->order_no : 'New Job Order' }}</h2>
            <p>{{ $order->exists ? 'Job order ki details update karein.' : 'Naya job order banayein: customer, description, size aur qty.' }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ $order->exists ? route('job-orders.show', $order) : route('job-orders.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    @if($customers->isEmpty())
        <div class="alert alert-info">
            <span>Pehle koi customer add karein, phir job order banega.</span>
            <a href="{{ route('customers.create') }}" class="btn btn-dark btn-sm">Add Customer</a>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $order->exists ? route('job-orders.update', $order) : route('job-orders.store') }}">
                @csrf
                @if($order->exists) @method('PUT') @endif

                <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 14px;margin-bottom:14px;font-size:0.875rem;">
                    <div><span style="color:#64748b;">Job Order No:</span> <b id="wizard-order-no">{{ $order->exists ? $order->order_no : 'Auto (New)' }}</b></div>
                    <div><span style="color:#64748b;">BL No:</span> <b id="wizard-bl-no">{{ old('bl_no', $order->bl_no) ?: '-' }}</b></div>
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;border-bottom:1px solid var(--border, #e5e7eb);padding-bottom:12px;">
                    <button type="button" class="btn btn-primary stage-tab" data-target="1">1. Job Order</button>
                    <button type="button" class="btn btn-outline stage-tab" data-target="2">2. GD Clearance</button>
                    <button type="button" class="btn btn-outline stage-tab" data-target="3">3. Shipline</button>
                    <button type="button" class="btn btn-outline stage-tab" data-target="4">4. Transport &amp; Port</button>
                    <button type="button" class="btn btn-outline stage-tab" data-target="5">5. Final View</button>
                </div>

                <div class="stage-panel" data-stage="1">
                <div class="form-grid cols-4">
                    <div class="field">
                        <label for="customer_id">Customer <span class="req">*</span></label>
                        <select id="customer_id" name="customer_id" required class="@error('customer_id') is-invalid @enderror">
                            <option value="">-- Select Customer --</option>
                            @foreach($customers as $c)
                                @php $def = $customerDefaults[$c->id] ?? ['consignee_name' => '', 'consignee_phone' => '', 'border_agent' => '']; @endphp
                                <option value="{{ $c->id }}"
                                        data-consignee-name="{{ $def['consignee_name'] }}"
                                        data-consignee-phone="{{ $def['consignee_phone'] }}"
                                        data-border-agent="{{ $def['border_agent'] }}"
                                        @selected(old('customer_id', $order->customer_id ?? $selectedCustomer) == $c->id)>
                                    {{ $c->name }}@if($c->company) ({{ $c->company }})@endif
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <input type="hidden" name="status" value="{{ old('status', $order->status ?? 'pending') }}">

                    <div class="field">
                        <label for="description">Commodity <span class="req">*</span></label>
                        <textarea id="description" name="description" required placeholder="Maal ki tafseel, e.g. Steel Fabrication, Machinery...">{{ old('description', $order->description) }}</textarea>
                        @error('description') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="consignee_name">Consignee Name (optional)</label>
                        <input type="text" id="consignee_name" name="consignee_name" value="{{ old('consignee_name', $order->consignee_name) }}" placeholder="e.g. ABC Imports">
                    </div>

                    <div class="field">
                        <label for="consignee_phone">Consignee Number (optional)</label>
                        <input type="text" id="consignee_phone" name="consignee_phone" value="{{ old('consignee_phone', $order->consignee_phone) }}" placeholder="e.g. 03XX-XXXXXXX">
                        @error('consignee_phone') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="border_agent">Border Agent (optional)</label>
                        <input type="text" id="border_agent" name="border_agent" list="border-agent-options" value="{{ old('border_agent', $order->border_agent) }}" placeholder="e.g. Haji Gul - 0300-1234567">
                        <datalist id="border-agent-options">
                            @foreach($borderAgents ?? [] as $agent)
                                <option value="{{ $agent }}">
                            @endforeach
                        </datalist>
                        @error('border_agent') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="bl_no">BL No.</label>
                        <input type="text" id="bl_no" name="bl_no" value="{{ old('bl_no', $order->bl_no) }}" placeholder="e.g. BL-123456">
                        @error('bl_no') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="order_date">Order Date</label>
                        <input type="date" id="order_date" name="order_date" value="{{ old('order_date', $order->order_date ? \Illuminate\Support\Carbon::parse($order->order_date)->toDateString() : now()->toDateString()) }}">
                        @error('order_date') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                            <label style="margin:0;">Container No.(s)</label>
                            <button type="button" class="btn btn-outline btn-sm" id="add-jo-container-btn" style="padding:2px 8px;font-size:11px;">+ Add</button>
                        </div>
                        <input type="hidden" id="container_no" name="container_no" value="{{ old('container_no', $order->container_no) }}">
                        <div id="jo-containers-list" style="display:flex;flex-direction:column;gap:5px;">
                            @php
                                $rawJoC = (string) old('container_no', $order->container_no);
                                $joContainers = array_values(array_filter(array_map('trim', explode(',', $rawJoC)), fn ($v) => $v !== '' && strtoupper($v) !== 'N/A'));
                                if (empty($joContainers) && $order->exists) {
                                    $joContainers = $order->deposits->pluck('container_no')
                                        ->merge($order->portEntries->pluck('container_no'))
                                        ->flatMap(fn ($v) => array_map('trim', explode(',', (string) $v)))
                                        ->filter(fn ($v) => $v !== '' && strtoupper($v) !== 'N/A')
                                        ->unique()
                                        ->values()
                                        ->all();
                                }
                                if (empty($joContainers)) $joContainers = [''];
                            @endphp
                            @foreach($joContainers as $jc)
                                <div class="jo-c-row" style="display:flex;gap:4px;">
                                    <input type="text" class="jo-container-input" value="{{ $jc }}" placeholder="e.g. MSKU1234567" oninput="syncJoContainers()">
                                    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.jo-c-row').remove();syncJoContainers();" title="Remove">&times;</button>
                                </div>
                            @endforeach
                        </div>
                        <script>
                            function syncJoContainers() {
                                const vals = Array.from(document.querySelectorAll('.jo-container-input')).map(i => i.value.trim()).filter(Boolean);
                                const hidden = document.getElementById('container_no');
                                if (hidden) hidden.value = vals.join(', ');
                                const tvInputs = document.querySelectorAll('.tv-container-input');
                                vals.forEach((v, idx) => {
                                    if (tvInputs[idx]) tvInputs[idx].value = v;
                                });
                            }
                            document.getElementById('add-jo-container-btn')?.addEventListener('click', function() {
                                const list = document.getElementById('jo-containers-list');
                                const row = document.createElement('div');
                                row.className = 'jo-c-row';
                                row.style.cssText = 'display:flex;gap:4px;';
                                row.innerHTML = '<input type="text" class="jo-container-input" placeholder="e.g. MSKU1234567" oninput="syncJoContainers()"><button type="button" class="btn btn-danger btn-sm" onclick="this.closest(\'.jo-c-row\').remove();syncJoContainers();" title="Remove">&times;</button>';
                                list.appendChild(row);
                            });
                            document.querySelector('form')?.addEventListener('submit', syncJoContainers);
                        </script>
                    </div>



                    <div class="field">
                        <label for="no_of_packages">No. of Packages</label>
                        <input type="text" id="no_of_packages" name="no_of_packages" value="{{ old('no_of_packages', $order->no_of_packages) }}" placeholder="e.g. 120 Cartons / 10 Pallets">
                        @error('no_of_packages') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="document_received_date">Document Received Date</label>
                        <input type="date" id="document_received_date" name="document_received_date" value="{{ old('document_received_date', $order->document_received_date ? \Illuminate\Support\Carbon::parse($order->document_received_date)->toDateString() : '') }}">
                        @error('document_received_date') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="vessel_name">Vessel Name</label>
                        <input type="text" id="vessel_name" name="vessel_name" value="{{ old('vessel_name', $order->vessel_name) }}" placeholder="e.g. MV Maersk Karachi">
                        @error('vessel_name') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                        <div class="field">
                            <label for="vessel_eta">Vessel ETA Date</label>
                            <input type="date" id="vessel_eta" name="vessel_eta" min="2000-01-01" max="2099-12-31" value="{{ old('vessel_eta', $order->vessel_eta ? \Illuminate\Support\Carbon::parse($order->vessel_eta)->toDateString() : '') }}">
                            @error('vessel_eta') <div class="error-text">{{ $message }}</div> @enderror
                        </div>

                    <div class="field">
                        <label for="release_order_status">Release Order Status</label>
                        <select id="release_order_status" name="release_order_status">
                            <option value="pending" @selected(old('release_order_status', $order->release_order_status ?? 'pending') === 'pending')>Pending (DO Not Cleared)</option>
                            <option value="cleared" @selected(old('release_order_status', $order->release_order_status) === 'cleared')>Cleared (Ready for Shipline DO)</option>
                            <option value="hold" @selected(old('release_order_status', $order->release_order_status) === 'hold')>Hold</option>
                        </select>
                        <small style="color:#6b7280;font-size:0.78rem;">Jab tak Release Order Clear nahi hoga, Shipping Line se DO clear nahi hoga.</small>
                    </div>

                    <div class="field">
                        <label for="release_order_date">Release Order Date (Expected / Cleared)</label>
                        <input type="date" id="release_order_date" name="release_order_date" value="{{ old('release_order_date', $order->release_order_date ? \Illuminate\Support\Carbon::parse($order->release_order_date)->toDateString() : '') }}">
                        @error('release_order_date') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field col-2">
                        <label for="notes">Notes (optional)</label>
                        <textarea id="notes" name="notes" placeholder="Koi khaas hidayat...">{{ old('notes', $order->notes) }}</textarea>
                    </div>
                </div>
                </div>

                <div class="stage-panel" data-stage="2" style="display:none;">
                    <p style="margin-bottom:12px;color:#6b7280;font-size:0.9rem;">GD Clearance details (status set karke aap Next step par ja sakte hain ya yahin save kar sakte hain):</p>
                    <div class="form-grid cols-4">
                        @php $existingTransport = $order->exists ? $order->transports->first() : null; @endphp
                        <div class="field">
                            <label for="gd_no">GD No.</label>
                            <input type="text" id="gd_no" name="gd_no" value="{{ old('gd_no', $order->gd_no) }}" placeholder="e.g. KAPE-HC-12345">
                        </div>
                        <div class="field">
                            <label for="igm_no">IGM No.</label>
                            <input type="text" id="igm_no" name="igm_no" value="{{ old('igm_no', $order->igm_no) }}" placeholder="e.g. IGM-12345">
                            @error('igm_no') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="index_no">Index No.</label>
                            <input type="text" id="index_no" name="index_no" value="{{ old('index_no', $order->index_no) }}" placeholder="e.g. IDX-123">
                            @error('index_no') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="gd_date">GD Date</label>
                            <input type="date" id="gd_date" name="gd_date" value="{{ old('gd_date', $order->gd_date ? \Illuminate\Support\Carbon::parse($order->gd_date)->toDateString() : '') }}">
                        </div>
                        <div class="field">
                            <label for="gd_status">GD Status</label>
                            <select id="gd_status" name="gd_status">
                                <option value="pending" @selected(old('gd_status', $order->gd_status ?? 'pending') === 'pending')>Pending</option>
                                <option value="filed" @selected(old('gd_status', $order->gd_status) === 'filed')>Filed</option>
                                <option value="examination" @selected(old('gd_status', $order->gd_status) === 'examination')>Examination</option>
                                <option value="scanning" @selected(old('gd_status', $order->gd_status) === 'scanning')>Scanning</option>
                                <option value="cleared" @selected(old('gd_status', $order->gd_status) === 'cleared')>Cleared (Ready for Next Step)</option>
                                <option value="hold" @selected(old('gd_status', $order->gd_status) === 'hold')>Hold</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="commodity">Commodity</label>
                            <input type="text" id="commodity" name="commodity" value="{{ old('commodity', $order->commodity ?: $order->description) }}" placeholder="e.g. Steel Fabrication / Machinery">
                            @error('commodity') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="assessable_value">Assessment (PKR)</label>
                            <input type="number" id="assessable_value" name="assessable_value" min="0" step="0.01" value="{{ old('assessable_value', $order->assessable_value ?? 0) }}" placeholder="e.g. 500000">
                            @error('assessable_value') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="duty">Duty (PKR)</label>
                            <input type="number" id="duty" name="duty" min="0" step="0.01" value="{{ old('duty', $order->duty ?? 0) }}" placeholder="e.g. 50000" oninput="calcInsComm()">
                            @error('duty') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="insurance_company">Insurance Company</label>
                            <select id="insurance_company" name="insurance_company">
                                <option value="">-- Select Insurance Company --</option>
                                @foreach($insuranceCompanies as $company)
                                    <option value="{{ $company }}" @selected(old('insurance_company', $order->insurance_company) === $company)>{{ $company }}</option>
                                @endforeach
                            </select>
                            @error('insurance_company') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                        <div class="field">
                            <label for="insurance_commission_percent">Insurance Commission (%)</label>
                            <input type="number" id="insurance_commission_percent" name="insurance_commission_percent" min="0" max="100" step="0.01" value="{{ old('insurance_commission_percent', $order->insurance_commission_percent ?? 0) }}" placeholder="e.g. 10" oninput="calcInsComm()">
                            <small id="ins_comm_preview" style="color:#0f766e;font-weight:600;display:block;margin-top:4px;">
                                Commission Payable: {{ pkr($order->insurance_commission_amount ?? 0) }}
                            </small>
                            <script>
                                function calcInsComm() {
                                    var duty = parseFloat((document.getElementById('duty').value || '0').replace(/,/g, '')) || 0;
                                    var pct = parseFloat((document.getElementById('insurance_commission_percent').value || '0').replace(/,/g, '')) || 0;
                                    var amt = (duty * pct / 100).toFixed(2);
                                    document.getElementById('ins_comm_preview').innerText = 'Commission Payable: PKR ' + Number(amt).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                                }
                                document.addEventListener('DOMContentLoaded', calcInsComm);
                            </script>
                        </div>
                        <div class="field">
                            <label for="gd_weight">GD Weight</label>
                            <input type="text" id="gd_weight" name="gd_weight" value="{{ old('gd_weight', $order->gd_weight ?? '') }}" placeholder="e.g. 24,500 KG">
                            @error('gd_weight') <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                        <div class="field col-2">
                            <label for="gd_remarks">GD Remarks (optional)</label>
                            <input type="text" id="gd_remarks" name="gd_remarks" value="{{ old('gd_remarks', $order->gd_remarks) }}" placeholder="Optional...">
                        </div>
                    </div>
                </div>

                <div class="stage-panel" data-stage="4" style="display:none;">
                    <p style="margin-bottom:12px;color:#6b7280;font-size:0.9rem;">Transport details (optional — agar abhi entry nahi karni to skip kar sakte hain):</p>
                    <div class="form-grid cols-4">
                        @php $existingTransport = $order->exists ? $order->transports->first() : null; @endphp
                        <div class="field">
                            <label for="saved_transport_select">Select Saved Transport (optional)</label>
                            <select id="saved_transport_select">
                                <option value="">-- Select Saved Transport --</option>
                                @foreach($transporters as $tr)
                                    <option value="{{ $tr->id }}"
                                            data-name="{{ $tr->transport_name }}"
                                            data-phone="{{ $tr->transport_phone }}"
                                            data-address="{{ $tr->transport_address }}">
                                        {{ $tr->transport_name }}@if($tr->transport_phone) ({{ $tr->transport_phone }})@endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-2" style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
                            <div class="field" style="margin:0;">
                                <label for="transport_name">Transport Name</label>
                                <input type="text" id="transport_name" name="transport_name" value="{{ old('transport_name', $existingTransport?->transport_name) }}" placeholder="e.g. Al-Madina Goods Transport">
                            </div>
                            <div class="field" style="margin:0;">
                                <label for="transport_phone">Transport Phone</label>
                                <input type="text" id="transport_phone" name="transport_phone" value="{{ old('transport_phone', $existingTransport?->transport_phone) }}" placeholder="03XX-XXXXXXX">
                            </div>
                            <div class="field" style="margin:0;">
                                <label for="transport_address">Transport Address</label>
                                <input type="text" id="transport_address" name="transport_address" value="{{ old('transport_address', $existingTransport?->transport_address) }}" placeholder="e.g. Mauripur Road, Karachi">
                            </div>
                        </div>
                        <div class="field">
                            <label for="transport_demand_date">Demand Date</label>
                            <input type="date" id="transport_demand_date" name="transport_demand_date" value="{{ old('transport_demand_date', now()->toDateString()) }}">
                        </div>
                        <div class="field">
                            <label for="transport_from">From Location (Port)</label>
                            <select id="transport_from" name="transport_from">
                                <option value="">-- Select Port --</option>
                                <option value="KICT" @selected(old('transport_from', $existingTransport?->from_location) === 'KICT')>KICT</option>
                                <option value="QICT" @selected(old('transport_from', $existingTransport?->from_location) === 'QICT')>QICT</option>
                                <option value="SAPT" @selected(old('transport_from', $existingTransport?->from_location) === 'SAPT')>SAPT</option>
                                <option value="KGTL" @selected(old('transport_from', $existingTransport?->from_location) === 'KGTL')>KGTL</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="transport_to">To Location (Border / Destination)</label>
                            <input type="text" id="transport_to" name="transport_to" list="border-options" value="{{ old('transport_to', $existingTransport?->to_location) }}" placeholder="e.g. Chaman Border, Torkham Border, Ghulam Khan">
                            <datalist id="border-options">
                                <option value="Chaman Border">
                                <option value="Torkham Border">
                                <option value="Ghulam Khan">
                            </datalist>
                        </div>
                        <div class="field">
                            <label for="transport_fare">Fare Amount (PKR)</label>
                            <input type="number" id="transport_fare" name="transport_fare" min="0" step="0.01" value="{{ old('transport_fare', $existingTransport?->fare_amount ?? 0) }}">
                        </div>
                        <div class="field">
                            <label for="transport_notes">Transport Notes</label>
                            <input type="text" id="transport_notes" name="transport_notes" value="{{ old('transport_notes', $existingTransport?->notes) }}" placeholder="Optional...">
                        </div>
                        <div class="field" style="grid-column: 1 / -1;">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:6px;">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <label style="margin:0;">Vehicles, Containers &amp; Drivers</label>
                                    <span id="gate-out-summary-badge" class="badge badge-gold" style="font-size:11px;"></span>
                                </div>
                                <button type="button" class="btn btn-outline btn-sm" id="add-transport-vehicle-btn">+ Add More</button>
                            </div>
                            <div id="transport-vehicles-list" style="display:flex;flex-direction:column;gap:8px;">
                                @php
                                    $tvRows = old('transport_vehicles');
                                    if (!$tvRows) {
                                        $cList = array_values(array_filter(array_map('trim', explode(',', (string) ($order->container_no ?? '')))));
                                        $existingTrs = $order->exists ? $order->transports->values() : collect();
                                        $rowCount = max(1, count($cList), $existingTrs->count());
                                        $tvRows = [];
                                        for ($idx = 0; $idx < $rowCount; $idx++) {
                                            $t = $existingTrs->get($idx);
                                            $tvRows[] = [
                                                'loading_date' => ($t && $t->status === 'gate_out' && $t->trip_date) ? \Illuminate\Support\Carbon::parse($t->trip_date)->toDateString() : '',
                                                'vehicle_no' => $t?->vehicle?->vehicle_no ?? '',
                                                'container_no' => $cList[$idx] ?? '',
                                                'driver_name' => ($t && $t->driver_name !== 'TBD') ? $t->driver_name : '',
                                                'driver_phone' => $t?->driver_phone ?? '',
                                            ];
                                        }
                                    }
                                @endphp
                                @foreach($tvRows as $idx => $tv)
                                    @php
                                        $tvDate = $tv['loading_date'] ?? '';
                                        $tvFuture = $tvDate && \Illuminate\Support\Carbon::parse($tvDate)->isFuture();
                                        $tvPending = !empty($tv['is_pending']) || !$tvDate || $tvFuture;
                                    @endphp
                                    <div class="tv-row" style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto auto;gap:8px;align-items:end;">
                                        <div>
                                            <small style="color:#64748b;">Loading Date</small>
                                            <input type="date" class="tv-loading-date" name="transport_vehicles[{{ $idx }}][loading_date]" value="{{ $tvDate }}" onchange="if(this.value){this.closest('.tv-row').querySelector('.tv-pending-chk').checked=false;} updateGateOutSummary()">
                                        </div>
                                        <div>
                                            <small style="color:#64748b;">Vehicle (No.)</small>
                                            <input type="text" name="transport_vehicles[{{ $idx }}][vehicle_no]" value="{{ $tv['vehicle_no'] ?? '' }}" placeholder="e.g. TKA-1234">
                                        </div>
                                        <div>
                                            <small style="color:#64748b;">Container No.</small>
                                            <input type="text" class="tv-container-input" name="transport_vehicles[{{ $idx }}][container_no]" value="{{ $tv['container_no'] ?? '' }}" placeholder="e.g. MSKU1234567">
                                        </div>
                                        <div>
                                            <small style="color:#64748b;">Driver Phone</small>
                                            <input type="text" name="transport_vehicles[{{ $idx }}][driver_phone]" value="{{ $tv['driver_phone'] ?? '' }}" placeholder="03XX-XXXXXXX">
                                        </div>
                                        <label style="display:inline-flex;align-items:center;gap:5px;height:36px;padding:0 8px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;cursor:pointer;font-size:12px;font-weight:600;color:#334155;white-space:nowrap;margin:0;">
                                            <input type="checkbox" class="tv-pending-chk" name="transport_vehicles[{{ $idx }}][is_pending]" value="1" @checked($tvPending) onchange="if(this.checked){this.closest('.tv-row').querySelector('.tv-loading-date').value='';} updateGateOutSummary()">
                                            Pending
                                        </label>
                                        <button type="button" class="btn btn-danger btn-sm tv-remove-btn" onclick="this.closest('.tv-row').remove(); updateGateOutSummary();" title="Remove">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                            <script>
                                function updateGateOutSummary() {
                                    const rows = document.querySelectorAll('#transport-vehicles-list .tv-row');
                                    const today = new Date().toISOString().slice(0, 10);
                                    const total = rows.length;
                                    let out = 0;
                                    rows.forEach(r => {
                                        const d = r.querySelector('.tv-loading-date');
                                        const chk = r.querySelector('.tv-pending-chk');
                                        const val = d ? d.value : '';
                                        if (val && val <= today && !(chk && chk.checked)) {
                                            out++;
                                        }
                                    });
                                    const pending = total - out;
                                    const badge = document.getElementById('gate-out-summary-badge');
                                    if (!badge) return;
                                    if (total === 0) {
                                        badge.textContent = '';
                                        return;
                                    }
                                    if (pending === 0) {
                                        badge.className = 'badge badge-green';
                                        badge.textContent = `All Gate Out (${out}/${total})`;
                                    } else {
                                        badge.className = out > 0 ? 'badge badge-gold' : 'badge badge-red';
                                        badge.textContent = `${out} Gate Out · ${pending} Pending`;
                                    }
                                }
                                (function(){
                                    let tvIdx = {{ count($tvRows) }};
                                    document.getElementById('add-transport-vehicle-btn')?.addEventListener('click', function(){
                                        const list = document.getElementById('transport-vehicles-list');
                                        const row = document.createElement('div');
                                        row.className = 'tv-row';
                                        row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto auto;gap:8px;align-items:end;';
                                        row.innerHTML = `
                                            <div><small style="color:#64748b;">Loading Date</small><input type="date" class="tv-loading-date" name="transport_vehicles[${tvIdx}][loading_date]" onchange="if(this.value){this.closest('.tv-row').querySelector('.tv-pending-chk').checked=false;} updateGateOutSummary()"></div>
                                            <div><small style="color:#64748b;">Vehicle (No.)</small><input type="text" name="transport_vehicles[${tvIdx}][vehicle_no]" placeholder="e.g. TKA-1234"></div>
                                            <div><small style="color:#64748b;">Container No.</small><input type="text" class="tv-container-input" name="transport_vehicles[${tvIdx}][container_no]" placeholder="e.g. MSKU1234567"></div>
                                            <div><small style="color:#64748b;">Driver Phone</small><input type="text" name="transport_vehicles[${tvIdx}][driver_phone]" placeholder="03XX-XXXXXXX"></div>
                                            <label style="display:inline-flex;align-items:center;gap:5px;height:36px;padding:0 8px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;cursor:pointer;font-size:12px;font-weight:600;color:#334155;white-space:nowrap;margin:0;"><input type="checkbox" class="tv-pending-chk" name="transport_vehicles[${tvIdx}][is_pending]" value="1" checked onchange="if(this.checked){this.closest('.tv-row').querySelector('.tv-loading-date').value='';} updateGateOutSummary()">Pending</label>
                                            <button type="button" class="btn btn-danger btn-sm tv-remove-btn" onclick="this.closest('.tv-row').remove(); updateGateOutSummary();" title="Remove">&times;</button>
                                        `;
                                        list.appendChild(row);
                                        tvIdx++;
                                        updateGateOutSummary();
                                    });
                                    document.addEventListener('DOMContentLoaded', updateGateOutSummary);
                                    updateGateOutSummary();
                                })();
                            </script>
                        </div>
                    </div>
                </div>

                <div class="stage-panel" data-stage="5" style="display:none;">
                    @php
                        $fvDep = $order->exists ? $order->deposits->first() : null;
                        $fvTr = $order->exists ? $order->transports->first() : null;
                        $fvPe = $order->exists ? $order->portEntries->first() : null;
                        $fvPortTotal = $order->exists ? (float) $order->portEntries->sum('charges') : 0.0;
                        $fvOtherExp = $order->exists ? (float) $order->expenses->sum('amount') : 0.0;
                        $fvContainers = $order->exists
                            ? array_values(array_filter(array_map('trim', explode(',', (string) ($order->container_no ?: ($fvDep?->container_no ?? ''))))))
                            : [];
                        $fvTrList = $order->exists ? $order->transports->values() : collect();
                        $fvRowCount = max(8, count($fvContainers), $fvTrList->count());
                        $fvPnlTotal = $order->exists ? (float) ($order->total_amount ?? 0) : 0.0;
                        $fvPnlCost = $order->exists ? (float) $order->totalCost() : 0.0;
                        $fvPnlNet = $order->exists ? (float) $order->profit() : 0.0;
                    @endphp
                    <style>
                        .fv-wrap { margin-top: 4px; }
                        .fv-actions { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 10px; }
                        .fv-sheet {
                            max-width: 860px;
                            margin: 0 auto;
                            background: #fff;
                            border: 1.5px solid #111827;
                            padding: 20px 24px 22px;
                            font-family: Arial, Helvetica, sans-serif;
                            color: #111827;
                            font-size: 12px;
                        }
                        .fv-sheet-header {
                            display: flex;
                            justify-content: space-between;
                            align-items: flex-start;
                            border-bottom: 2px solid #111827;
                            padding-bottom: 8px;
                            margin-bottom: 12px;
                        }
                        .fv-brand h3 {
                            margin: 0;
                            font-size: 20px;
                            letter-spacing: 0.4px;
                            text-transform: uppercase;
                            color: #0f172a;
                        }
                        .fv-brand .fv-subtitle {
                            margin: 2px 0 0;
                            font-size: 13px;
                            font-style: italic;
                            font-weight: 600;
                            color: #334155;
                        }
                        .fv-phones {
                            text-align: right;
                            font-size: 11px;
                            line-height: 1.45;
                            font-weight: 600;
                            color: #111827;
                            white-space: nowrap;
                        }
                        .fv-line-row { display: flex; gap: 14px; margin-bottom: 9px; align-items: baseline; flex-wrap: wrap; }
                        .fv-f { display: flex; align-items: baseline; gap: 5px; flex: 1; min-width: 180px; }
                        .fv-f.w-40 { flex: 0.8; }
                        .fv-f.w-60 { flex: 1.2; }
                        .fv-lbl { font-weight: 700; white-space: nowrap; font-size: 11.5px; }
                        .fv-val {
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
                        .fv-val.short { flex: 0 0 82px; min-width: 70px; }
                        .fv-two-cols {
                            display: grid;
                            grid-template-columns: 1fr 1fr;
                            gap: 18px;
                            margin-top: 10px;
                            border-top: 1.5px solid #111827;
                            border-bottom: 1.5px solid #111827;
                            padding: 12px 0 8px;
                        }
                        .fv-col-box { display: flex; flex-direction: column; gap: 8px; }
                        .fv-col-box.left { border-right: 1px solid #94a3b8; padding-right: 16px; }
                        .fv-ctbl { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 11.5px; }
                        .fv-ctbl th { text-align: left; padding: 6px; border-bottom: 1.5px solid #111827; font-weight: 700; background: #f8fafc; }
                        .fv-ctbl td { padding: 6px; border-bottom: 1px solid #334155; height: 25px; font-weight: 600; }
                        .fv-ctbl th.idx, .fv-ctbl td.idx { width: 28px; text-align: center; }
                        .fv-footer-rows { margin-top: 14px; display: flex; flex-direction: column; gap: 9px; }
                        .fv-pnl-bar {
                            margin-top: 12px;
                            border-top: 1.5px solid #111827;
                            padding-top: 8px;
                            display: grid;
                            grid-template-columns: repeat(3, 1fr);
                            gap: 10px;
                            font-size: 11.5px;
                        }
                        .fv-pnl-box {
                            border: 1px solid #cbd5e1;
                            border-radius: 4px;
                            padding: 6px 10px;
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            background: #f8fafc;
                        }
                        .fv-pnl-box span { font-weight: 700; color: #334155; }
                        .fv-pnl-box b { font-size: 12.5px; color: #0f172a; }
                        .fv-pnl-box.profit b { color: #059669; }
                        .fv-pnl-box.loss b { color: #dc2626; }
                        @media (max-width: 768px) {
                            .fv-two-cols { grid-template-columns: 1fr; }
                            .fv-col-box.left { border-right: none; padding-right: 0; border-bottom: 1px solid #94a3b8; padding-bottom: 10px; }
                            .fv-pnl-bar { grid-template-columns: 1fr; }
                        }
                    </style>

                    <div class="fv-wrap">
                        @if($order->exists)
                            <div class="fv-actions no-print">
                                <a href="{{ route('job-orders.lifting-letter', $order) }}" class="btn btn-outline btn-sm">Vehicle Lifting Letter</a>
                                <a href="{{ route('job-orders.print', $order) }}" target="_blank" class="btn btn-dark btn-sm">Print / Save as PDF</a>
                            </div>
                        @endif

                        <div class="fv-sheet">
                            <div class="fv-sheet-header">
                                <div class="fv-brand">
                                    <h3>MYM ENTERPRISES / SETHI BROTHERS</h3>
                                    <div class="fv-subtitle">Custom Clearing &amp; Forwarding Agent</div>
                                </div>
                                <div class="fv-phones">
                                    Ph: 0346-2008205<br>
                                    0313-2037937
                                </div>
                            </div>

                            <div class="fv-line-row">
                                <div class="fv-f w-40"><span class="fv-lbl">File No.</span><span class="fv-val" id="fv_order_no">{{ $order->order_no ?? '' }}</span></div>
                                <div class="fv-f w-60"><span class="fv-lbl">Border Agent</span><span class="fv-val" id="fv_border_agent">{{ $order->border_agent ?: '' }}</span></div>
                            </div>
                            <div class="fv-line-row">
                                <div class="fv-f w-40"><span class="fv-lbl">D/o Received on</span><span class="fv-val" id="fv_do_received">{{ ($order->do_status ?? 'pending') === 'received' ? ($order->do_payment_date ? fmt_date($order->do_payment_date) : 'Received') : '' }}</span></div>
                                <div class="fv-f w-60"><span class="fv-lbl">Consignee</span><span class="fv-val" id="fv_consignee">{{ $order->consignee_name ?: ($order->customer->name ?? '') }}</span></div>
                            </div>
                            <div class="fv-line-row">
                                <div class="fv-f w-40"><span class="fv-lbl">NOC Valid</span><span class="fv-val"></span></div>
                                <div class="fv-f w-60"><span class="fv-lbl">Address</span><span class="fv-val" id="fv_address">{{ $order->customer->address ?? '' }}</span></div>
                            </div>
                            <div class="fv-line-row">
                                <div class="fv-f w-40"><span class="fv-lbl">No. of Pkgs</span><span class="fv-val" id="fv_no_of_packages">{{ $order->no_of_packages ?: '' }}</span></div>
                                <div class="fv-f"><span class="fv-lbl">Description</span><span class="fv-val" id="fv_description">{{ $order->description ?: '' }}</span></div>
                                <div class="fv-f w-40"><span class="fv-lbl">Prepaid by</span><span class="fv-val" id="fv_prepaid_by">{{ $order->customer->name ?? '' }}</span></div>
                            </div>

                            <div class="fv-two-cols">
                                <div class="fv-col-box left">
                                    <div class="fv-f"><span class="fv-lbl">Documents Rece. Dt</span><span class="fv-val" id="fv_doc_rece_dt">{{ $order->document_received_date ? fmt_date($order->document_received_date) : '' }}</span></div>
                                    <div class="fv-f"><span class="fv-lbl">Original/Surrender Rece. On</span><span class="fv-val"></span></div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">B/L No.</span><span class="fv-val" id="fv_bl_no">{{ $order->bl_no ?: '' }}</span>
                                        <span class="fv-lbl">DT</span><span class="fv-val short" id="fv_order_date">{{ $order->order_date ? fmt_date($order->order_date) : '' }}</span>
                                    </div>
                                    <div class="fv-f"><span class="fv-lbl">Shipping Co. Name</span><span class="fv-val" id="fv_shipping_line">{{ $fvDep?->shippingLine?->name ?? '' }}</span></div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">D/O INV Rs.</span><span class="fv-val" id="fv_do_amt">{{ (float)($order->do_payment_amount ?? 0) > 0 ? number_format($order->do_payment_amount, 0) : '' }}</span>
                                        <span class="fv-lbl">DT</span><span class="fv-val short" id="fv_do_dt">{{ $order->do_payment_date ? fmt_date($order->do_payment_date) : '' }}</span>
                                    </div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">Lolo Inv Rs.</span><span class="fv-val"></span>
                                        <span class="fv-lbl">DT</span><span class="fv-val short"></span>
                                    </div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">S/D Rs.</span><span class="fv-val" id="fv_sd_amt">{{ $fvDep && (float)$fvDep->deposit_amount > 0 ? number_format($fvDep->deposit_amount, 0) : '' }}</span>
                                        <span class="fv-lbl">DT</span><span class="fv-val short" id="fv_sd_dt">{{ $fvDep?->deposit_date ? fmt_date($fvDep->deposit_date) : '' }}</span>
                                    </div>
                                    <div class="fv-f"><span class="fv-lbl">A/C of</span><span class="fv-val" id="fv_ac_of">{{ $fvDep ? ($fvDep->paid_by === 'investor' ? ($fvDep->investor->name ?? 'Investor') : 'Office') : '' }}</span></div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">Case Sub</span><span class="fv-val"></span>
                                        <span class="fv-lbl">DT</span><span class="fv-val short"></span>
                                    </div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">Detention Amount Rs.</span><span class="fv-val">{{ $fvDep && (float)($fvDep->detention_amount ?? 0) > 0 ? number_format($fvDep->detention_amount, 0) : '' }}</span>
                                        <span class="fv-lbl">DT</span><span class="fv-val short"></span>
                                    </div>
                                    <div class="fv-f"><span class="fv-lbl">Free Days</span><span class="fv-val" id="fv_free_days">{{ $order->free_days ?: '' }}</span></div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">Rece Refund Rs.</span><span class="fv-val">{{ $fvDep && (float)($fvDep->refund_amount ?? 0) > 0 ? number_format($fvDep->refund_amount, 0) : '' }}</span>
                                        <span class="fv-lbl">DT</span><span class="fv-val short">{{ $fvDep?->refund_date ? fmt_date($fvDep->refund_date) : '' }}</span>
                                    </div>
                                    <div class="fv-f"><span class="fv-lbl">Carrier</span><span class="fv-val" id="fv_carrier">{{ $fvTr?->transport_name ?? '' }}</span></div>
                                </div>

                                <div class="fv-col-box">
                                    <div class="fv-f">
                                        <span class="fv-lbl">Vessel Name</span><span class="fv-val" id="fv_vessel">{{ $order->vessel_name ?: '' }}</span>
                                        <span class="fv-lbl">ETA Dt</span><span class="fv-val short" id="fv_eta">{{ $order->vessel_eta ? fmt_date($order->vessel_eta) : '' }}</span>
                                    </div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">IGM#</span><span class="fv-val" id="fv_igm_no">{{ $order->igm_no ?: '' }}</span>
                                        <span class="fv-lbl">Dt</span><span class="fv-val short" id="fv_igm_dt">{{ $order->release_order_date ? fmt_date($order->release_order_date) : '' }}</span>
                                    </div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">Index #</span><span class="fv-val" id="fv_index_no">{{ $order->index_no ?: '' }}</span>
                                        <span class="fv-lbl">Arrival</span><span class="fv-val short" id="fv_arrival">{{ $order->vessel_eta ? fmt_date($order->vessel_eta) : '' }}</span>
                                    </div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">ATTI No</span><span class="fv-val" id="fv_gd_no">{{ $order->gd_no ?: '' }}</span>
                                        <span class="fv-lbl">Dt</span><span class="fv-val short" id="fv_gd_dt">{{ $order->gd_date ? fmt_date($order->gd_date) : '' }}</span>
                                    </div>
                                    <div class="fv-f"><span class="fv-lbl">Insurance Co.</span><span class="fv-val" id="fv_ins_co">{{ $order->insurance_company ?: '' }}</span></div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">INSS Amount Rs.</span><span class="fv-val" id="fv_ins_amt">{{ (float)($order->insurance_commission_amount ?? 0) > 0 ? number_format($order->insurance_commission_amount, 0) : '' }}</span>
                                        <span class="fv-lbl">Dt</span><span class="fv-val short"></span>
                                    </div>
                                    <div class="fv-f">
                                        <span class="fv-lbl">Port Inv Rs.</span><span class="fv-val" id="fv_port_amt">{{ $fvPortTotal > 0 ? number_format($fvPortTotal, 0) : '' }}</span>
                                        <span class="fv-lbl">Dt</span><span class="fv-val short">{{ $fvPe?->entry_date ? fmt_date($fvPe->entry_date) : '' }}</span>
                                    </div>
                                    <div class="fv-f"><span class="fv-lbl">Over Weight</span><span class="fv-val" id="fv_weight">{{ $order->gd_weight ?: '' }}</span></div>
                                    <div class="fv-f"><span class="fv-lbl">Exa Exp:</span><span class="fv-val">{{ (float)($order->custom_expense ?? 0) > 0 ? number_format($order->custom_expense, 0) : '' }}</span></div>
                                    <div class="fv-f"><span class="fv-lbl">Labour Exp</span><span class="fv-val"></span></div>
                                    <div class="fv-f"><span class="fv-lbl">Other Exp</span><span class="fv-val">{{ $fvOtherExp > 0 ? number_format($fvOtherExp, 0) : '' }}</span></div>
                                    <div class="fv-f"><span class="fv-lbl">Documents Req</span><span class="fv-val"></span></div>
                                </div>
                            </div>

                            <table class="fv-ctbl">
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
                                <tbody id="fv_containers_body">
                                    @for($i = 0; $i < $fvRowCount; $i++)
                                        @php
                                            $rowTr = $fvTrList->get($i);
                                            $cNo = $fvContainers[$i] ?? '';
                                            $veh = $rowTr?->vehicle?->vehicle_no ?? '';
                                            $drv = '';
                                            if ($rowTr) {
                                                $drvName = ($rowTr->driver_name && $rowTr->driver_name !== 'TBD') ? $rowTr->driver_name : '';
                                                $drv = trim($drvName . ($rowTr->driver_phone ? ' / ' . $rowTr->driver_phone : ''));
                                            }
                                            $cyDate = $rowTr?->trip_date ? fmt_date($rowTr->trip_date) : '';
                                            $rDate = $fvDep?->empty_return_date ? fmt_date($fvDep->empty_return_date) : ($order->return_date ? fmt_date($order->return_date) : '');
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

                            <div class="fv-footer-rows">
                                <div class="fv-line-row">
                                    <div class="fv-f"><span class="fv-lbl">DOC Date:</span><span class="fv-val" id="fv_footer_doc_date">{{ $order->document_received_date ? fmt_date($order->document_received_date) : '' }}</span></div>
                                    <div class="fv-f"><span class="fv-lbl">CBC Date:</span><span class="fv-val"></span></div>
                                </div>
                                <div class="fv-line-row">
                                    <div class="fv-f w-40"><span class="fv-lbl">Bill No.</span><span class="fv-val" id="fv_bill_no">{{ $order->order_no ?? '' }}</span></div>
                                    <div class="fv-f w-60"><span class="fv-lbl">Dt:</span><span class="fv-val short" id="fv_bill_dt">{{ $order->order_date ? fmt_date($order->order_date) : '' }}</span></div>
                                </div>
                            </div>

                            <div class="fv-pnl-bar">
                                <div class="fv-pnl-box"><span>Total Bill</span><b id="fv_pnl_bill">{{ pkr($fvPnlTotal) }}</b></div>
                                <div class="fv-pnl-box"><span>Total Cost</span><b id="fv_pnl_cost">{{ pkr($fvPnlCost) }}</b></div>
                                <div class="fv-pnl-box {{ $fvPnlNet >= 0 ? 'profit' : 'loss' }}" id="fv_pnl_net_box">
                                    <span id="fv_pnl_net_lbl">{{ $fvPnlNet >= 0 ? 'Net Profit' : 'Net Loss' }}</span>
                                    <b id="fv_pnl_net">{{ pkr($fvPnlNet) }}</b>
                                </div>
                            </div>
                        </div>
                    </div>

                    <script>
                        function refreshFinalSummary() {
                            const val = (id) => {
                                const el = document.getElementById(id);
                                if (!el) return '';
                                if (el.tagName === 'SELECT') {
                                    if (!el.value) return '';
                                    const txt = (el.options[el.selectedIndex]?.text || '').trim();
                                    return txt.startsWith('—') ? '' : txt;
                                }
                                return (el.value || '').trim();
                            };
                            const set = (id, text) => {
                                const el = document.getElementById(id);
                                if (el && text !== null && text !== undefined) el.textContent = text;
                            };
                            const fmtD = (iso) => {
                                if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return iso || '';
                                const [y, m, d] = iso.split('-');
                                const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                                return `${parseInt(d,10)} ${months[parseInt(m,10)-1]} ${y}`;
                            };
                            const fmtN = (v) => {
                                const n = parseFloat(v || 0);
                                return n > 0 ? Math.round(n).toLocaleString('en-US') : '';
                            };

                            if (val('border_agent')) set('fv_border_agent', val('border_agent'));
                            if (val('consignee_name')) set('fv_consignee', val('consignee_name'));
                            if (val('customer_id')) {
                                set('fv_prepaid_by', val('customer_id'));
                                if (!val('consignee_name')) set('fv_consignee', val('customer_id'));
                            }
                            if (val('no_of_packages')) set('fv_no_of_packages', val('no_of_packages'));
                            if (val('description')) set('fv_description', val('description'));
                            if (val('document_received_date')) {
                                set('fv_doc_rece_dt', fmtD(val('document_received_date')));
                                set('fv_footer_doc_date', fmtD(val('document_received_date')));
                            }
                            if (val('bl_no')) set('fv_bl_no', val('bl_no'));
                            if (val('order_date')) {
                                set('fv_order_date', fmtD(val('order_date')));
                                set('fv_bill_dt', fmtD(val('order_date')));
                            }
                            if (val('shipline_shipping_line_id')) set('fv_shipping_line', val('shipline_shipping_line_id'));
                            if (val('do_status') === 'received') {
                                set('fv_do_received', val('do_payment_date') ? fmtD(val('do_payment_date')) : 'Received');
                            }
                            if (val('do_payment_amount')) set('fv_do_amt', fmtN(val('do_payment_amount')));
                            if (val('do_payment_date')) set('fv_do_dt', fmtD(val('do_payment_date')));
                            if (val('shipline_deposit_amount')) set('fv_sd_amt', fmtN(val('shipline_deposit_amount')));
                            if (val('shipline_deposit_date')) set('fv_sd_dt', fmtD(val('shipline_deposit_date')));
                            if (val('shipline_paid_by')) {
                                const pb = document.getElementById('shipline_paid_by')?.value;
                                set('fv_ac_of', pb === 'investor' ? (val('shipline_investor_id') || 'Investor') : 'Office');
                            }
                            if (val('shipline_free_days')) set('fv_free_days', val('shipline_free_days'));
                            if (val('transport_name')) set('fv_carrier', val('transport_name'));
                            if (val('vessel_name')) set('fv_vessel', val('vessel_name'));
                            if (val('vessel_eta')) {
                                set('fv_eta', fmtD(val('vessel_eta')));
                                set('fv_arrival', fmtD(val('vessel_eta')));
                            }
                            if (val('igm_no')) set('fv_igm_no', val('igm_no'));
                            if (val('release_order_date')) set('fv_igm_dt', fmtD(val('release_order_date')));
                            if (val('index_no')) set('fv_index_no', val('index_no'));
                            if (val('gd_no')) set('fv_gd_no', val('gd_no'));
                            if (val('gd_date')) set('fv_gd_dt', fmtD(val('gd_date')));
                            if (val('insurance_company')) set('fv_ins_co', val('insurance_company'));
                            if (val('gd_weight')) set('fv_weight', val('gd_weight'));

                            const tvRows = Array.from(document.querySelectorAll('#transport-vehicles-list .tv-row'));
                            if (tvRows.length) {
                                const tbody = document.getElementById('fv_containers_body');
                                if (tbody) {
                                    const totalRows = Math.max(8, tvRows.length);
                                    let html = '';
                                    for (let i = 0; i < totalRows; i++) {
                                        const r = tvRows[i];
                                        const cNo = r?.querySelector('.tv-container-input')?.value?.trim() || '';
                                        const veh = r?.querySelector('input[name$="[vehicle_no]"]')?.value?.trim() || '';
                                        const ph = r?.querySelector('input[name$="[driver_phone]"]')?.value?.trim() || '';
                                        const cy = r?.querySelector('.tv-loading-date')?.value?.trim() || '';
                                        html += `<tr><td class="idx">${i + 1}</td><td>${cNo}</td><td>${veh}</td><td>${ph ? '/ ' + ph : ''}</td><td>${fmtD(cy)}</td><td></td></tr>`;
                                    }
                                    tbody.innerHTML = html;
                                }
                            }
                        }
                        document.querySelectorAll('.stage-tab').forEach(btn => {
                            btn.addEventListener('click', () => { if (btn.dataset.target === '5') refreshFinalSummary(); });
                        });
                        document.querySelectorAll('.stage-next, [data-next-stage]').forEach(btn => {
                            btn.addEventListener('click', () => setTimeout(refreshFinalSummary, 50));
                        });
                        document.addEventListener('DOMContentLoaded', refreshFinalSummary);
                    </script>
                </div>

                <div class="stage-panel" data-stage="3" style="display:none;">
                    @php $existingDeposit = $order->exists ? $order->deposits->first() : null; @endphp
                    <p style="margin-bottom:12px;color:#6b7280;font-size:0.9rem;">Shipline DO, Payment &amp; Security Deposit details:</p>
                    <div class="form-grid">
                        <div class="field">
                            <label for="do_status">DO Status</label>
                            <select id="do_status" name="do_status">
                                <option value="pending" @selected(old('do_status', $order->do_status ?? 'pending') === 'pending')>Pending (Reh Gaya)</option>
                                <option value="received" @selected(old('do_status', $order->do_status) === 'received')>Received (Mil Gaya)</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="shipline_shipping_line_id">Shipping Line</label>
                            <select id="shipline_shipping_line_id" name="shipline_shipping_line_id">
                                <option value="">-- Select Shipping Line --</option>
                                @foreach($shippingLines as $sl)
                                    <option value="{{ $sl->id }}" @selected(old('shipline_shipping_line_id', $existingDeposit?->shipping_line_id) == $sl->id)>{{ $sl->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="shipline_container_no">Container No</label>
                            <input type="text" id="shipline_container_no" name="shipline_container_no" value="{{ old('shipline_container_no', $order->container_no) }}" placeholder="e.g. MSKU1234567">
                        </div>
                        <div class="field">
                            <label for="shipline_free_days">Free Days</label>
                            <input type="number" id="shipline_free_days" name="free_days" min="0" value="{{ old('free_days', $order->free_days ?? '') }}" placeholder="e.g. 28" oninput="var gd=document.getElementById('free_days'); if(gd) gd.value=this.value;">
                        </div>
                        <div class="field">
                            <label for="shipline_marka">Marka</label>
                            <input type="text" id="shipline_marka" name="marka" value="{{ old('marka', $order->marka ?? '') }}" placeholder="e.g. GHAZNI / WALI" oninput="var gd=document.getElementById('marka'); if(gd) gd.value=this.value;">
                        </div>
                        <div class="field">
                            <label for="shipline_paid_by">Paid By (Source)</label>
                            <select id="shipline_paid_by" name="shipline_paid_by">
                                <option value="office" @selected(old('shipline_paid_by', $existingDeposit?->paid_by ?? 'office') === 'office')>Office</option>
                                <option value="investor" @selected(old('shipline_paid_by', $existingDeposit?->paid_by) === 'investor')>Investor</option>
                            </select>
                        </div>
                        <div class="field shipline-investor-only" style="display:none;">
                            <label for="shipline_investor_id">Select Investor</label>
                            <select id="shipline_investor_id" name="shipline_investor_id">
                                <option value="">-- Select Investor --</option>
                                @foreach($investors as $inv)
                                    <option value="{{ $inv->id }}" @selected(old('shipline_investor_id', $existingDeposit?->investor_id) == $inv->id)>{{ $inv->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field shipline-investor-only" style="display:none;">
                            <label for="shipline_investor_commission_pct">Investor Commission (%)</label>
                            <input type="number" id="shipline_investor_commission_pct" name="shipline_investor_commission_pct" min="0" max="100" step="0.01" value="{{ old('shipline_investor_commission_pct', $existingDeposit?->investor_commission_pct ?? 0) }}" placeholder="e.g. 2.5">
                        </div>
                        <div class="field shipline-investor-only" style="display:none;">
                            <label for="shipline_investor_commission_pkr">Investor Commission (PKR)</label>
                            <input type="number" id="shipline_investor_commission_pkr" min="0" step="0.01" value="{{ $existingDeposit?->investor_commission_amount ?? 0 }}" placeholder="e.g. 2500">
                        </div>
                        <div class="field">
                            <label for="shipline_deposit_amount">Deposit Amount (PKR)</label>
                            <input type="number" id="shipline_deposit_amount" name="shipline_deposit_amount" min="0" step="0.01" value="{{ old('shipline_deposit_amount', $existingDeposit?->deposit_amount ?? 0) }}">
                        </div>
                        <div class="field">
                            <label for="shipline_deposit_date">Deposit Date</label>
                            <input type="date" id="shipline_deposit_date" name="shipline_deposit_date" value="{{ old('shipline_deposit_date', $existingDeposit?->deposit_date ? \Illuminate\Support\Carbon::parse($existingDeposit->deposit_date)->toDateString() : now()->toDateString()) }}">
                        </div>
                        <div class="field col-2">
                            <label for="shipline_remarks">Remarks</label>
                            <input type="text" id="shipline_remarks" name="shipline_remarks" value="{{ old('shipline_remarks') }}" placeholder="Optional...">
                        </div>
                    </div>
                </div>

                <div class="form-actions" style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                    <div style="display:flex;gap:8px;">
                        <a href="{{ $order->exists ? route('job-orders.show', $order) : route('job-orders.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="button" id="prev-stage" class="btn btn-outline" style="display:none;">Previous</button>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <input type="hidden" name="next_stage" id="next_stage_input" value="">
                        <button type="button" id="next-stage" class="btn btn-dark">Save &amp; Next</button>
                        <button type="submit" class="btn btn-primary">{{ $order->exists ? 'Update Job Order' : 'Save Job Order' }}</button>
                    </div>
                </div>
            </form>

            <script>
                (function () {
                    let current = {{ (int) request('stage', 1) }};
                    const total = 5;
                    const tabs = document.querySelectorAll('.stage-tab');
                    const panels = document.querySelectorAll('.stage-panel');
                    const prevBtn = document.getElementById('prev-stage');
                    const nextBtn = document.getElementById('next-stage');

                    function showStage(n) {
                        current = n;
                        panels.forEach(p => {
                            p.style.display = Number(p.dataset.stage) === n ? 'block' : 'none';
                        });
                        tabs.forEach(t => {
                            const active = Number(t.dataset.target) === n;
                            t.classList.toggle('btn-primary', active);
                            t.classList.toggle('btn-outline', !active);
                        });
                        prevBtn.style.display = n > 1 ? 'inline-flex' : 'none';
                        nextBtn.style.display = n < total ? 'inline-flex' : 'none';
                        if (n === 5 && typeof refreshFinalSummary === 'function') refreshFinalSummary();
                    }

                    tabs.forEach(t => t.addEventListener('click', () => showStage(Number(t.dataset.target))));
                    prevBtn.addEventListener('click', () => { if (current > 1) showStage(current - 1); });
                    nextBtn.addEventListener('click', async () => {
                        if (current >= total) return;
                        if (typeof syncJoContainers === 'function') syncJoContainers();
                        const form = nextBtn.closest('form');
                        if (form && !form.reportValidity()) return;

                        const origText = nextBtn.innerHTML;
                        nextBtn.disabled = true;
                        nextBtn.innerHTML = 'Saving...';
                        try {
                            const res = await fetch(form.action, {
                                method: 'POST',
                                body: new FormData(form),
                                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                            });
                            if (res.ok) {
                                const data = await res.json().catch(() => ({}));
                                if (data.id && !form.querySelector('input[name="_method"]')) {
                                    form.action = '/job-orders/' + data.id;
                                    const m = document.createElement('input');
                                    m.type = 'hidden'; m.name = '_method'; m.value = 'PUT';
                                    form.appendChild(m);
                                    const orderNoBadge = document.getElementById('wizard-order-no');
                                    if (orderNoBadge && data.order_no) orderNoBadge.textContent = data.order_no;
                                }
                                showStage(current + 1);
                                if (current === 5 && typeof refreshFinalSummary === 'function') refreshFinalSummary();
                            } else {
                                form.submit();
                            }
                        } catch (e) {
                            form.submit();
                        } finally {
                            nextBtn.disabled = false;
                            nextBtn.innerHTML = origText;
                        }
                    });
                    if (current > 1) showStage(current);
                    if (current === 5 && typeof refreshFinalSummary === 'function') refreshFinalSummary();

                    const blInput = document.getElementById('bl_no');
                    const blBadge = document.getElementById('wizard-bl-no');
                    if (blInput && blBadge) {
                        blInput.addEventListener('input', () => {
                            blBadge.textContent = blInput.value.trim() || '-';
                        });
                    }
                    const containerInput = document.getElementById('container_no');
                    const shiplineContainer = document.getElementById('shipline_container_no');
                    const portContainer = document.getElementById('port_container_no');
                    if (containerInput) {
                        containerInput.addEventListener('input', () => {
                            if (shiplineContainer) shiplineContainer.value = containerInput.value;
                            if (portContainer) portContainer.value = containerInput.value;
                        });
                    }

                    const shipPaidBy = document.getElementById('shipline_paid_by');
                    const shipInvFields = document.querySelectorAll('.shipline-investor-only');
                    const shipDepAmt = document.getElementById('shipline_deposit_amount');
                    const shipPct = document.getElementById('shipline_investor_commission_pct');
                    const shipPkr = document.getElementById('shipline_investor_commission_pkr');

                    function toggleShipInvestor() {
                        if (!shipPaidBy) return;
                        const isInv = shipPaidBy.value === 'investor';
                        shipInvFields.forEach(el => el.style.display = isInv ? 'block' : 'none');
                    }

                    function syncFromPct() {
                        const amt = parseFloat(shipDepAmt?.value || 0);
                        const pct = parseFloat(shipPct?.value || 0);
                        if (shipPkr) shipPkr.value = (Math.round(amt * pct) / 100).toFixed(2);
                    }

                    function syncFromPkr() {
                        const amt = parseFloat(shipDepAmt?.value || 0);
                        const pkr = parseFloat(shipPkr?.value || 0);
                        if (shipPct && amt > 0) shipPct.value = ((pkr / amt) * 100).toFixed(2);
                    }

                    if (shipPaidBy) {
                        shipPaidBy.addEventListener('change', toggleShipInvestor);
                        shipDepAmt?.addEventListener('input', syncFromPct);
                        shipPct?.addEventListener('input', syncFromPct);
                        shipPkr?.addEventListener('input', syncFromPkr);
                        toggleShipInvestor();
                        syncFromPct();
                    }

                    const savedTr = document.getElementById('saved_transport_select');
                    if (savedTr) {
                        savedTr.addEventListener('change', () => {
                            const opt = savedTr.options[savedTr.selectedIndex];
                            if (!opt || !opt.value) return;
                            const tName = document.getElementById('transport_name');
                            const tPhone = document.getElementById('transport_phone');
                            const tAddr = document.getElementById('transport_address');
                            if (tName) tName.value = opt.dataset.name || '';
                            if (tPhone) tPhone.value = opt.dataset.phone || '';
                            if (tAddr) tAddr.value = opt.dataset.address || '';
                        });
                    }

                    const customerSelect = document.getElementById('customer_id');
                    const customerFields = {
                        consignee_name: document.getElementById('consignee_name'),
                        consignee_phone: document.getElementById('consignee_phone'),
                        border_agent: document.getElementById('border_agent'),
                    };
                    if (customerSelect) {
                        let prevDefaults = { consignee_name: '', consignee_phone: '', border_agent: '' };

                        const readDefaults = (opt) => ({
                            consignee_name: opt?.dataset.consigneeName || '',
                            consignee_phone: opt?.dataset.consigneePhone || '',
                            border_agent: opt?.dataset.borderAgent || '',
                        });

                        const applyDefaults = (newDefaults, force = false) => {
                            Object.keys(customerFields).forEach((key) => {
                                const input = customerFields[key];
                                if (!input) return;
                                const current = input.value.trim();
                                if (force || current === '' || current === prevDefaults[key]) {
                                    input.value = newDefaults[key] || '';
                                }
                            });
                            prevDefaults = newDefaults;
                        };

                        const selectedOpt = customerSelect.options[customerSelect.selectedIndex];
                        prevDefaults = readDefaults(selectedOpt);
                        if (!@json($order->exists) && selectedOpt && selectedOpt.value) {
                            applyDefaults(readDefaults(selectedOpt), true);
                        }

                        customerSelect.addEventListener('change', () => {
                            const opt = customerSelect.options[customerSelect.selectedIndex];
                            applyDefaults(readDefaults(opt));
                        });
                    }
                })();
            </script>
        </div>
    </div>
@endsection
