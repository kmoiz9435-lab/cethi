@extends('layouts.app')

@section('title', $voucher->exists ? 'Edit ' . $voucher->typeLabel($voucher->type) : 'New Voucher')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        .dir-option { display:inline-flex; align-items:center; gap:8px; padding:9px 14px; border:1px solid #d9e0ec; border-radius:10px; cursor:pointer; background:#fff; font-weight:600; font-size:0.875rem; }
        .dir-option:has(input:checked) { border-color:#0f766e; background:#ecfdf5; color:#0f766e; }
        .dir-option small { font-weight:400; color:#64748b; }
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single {
            height: 40px; border: 1px solid #d9e0ec; border-radius: 9px; display: flex; align-items: center; padding: 0 8px;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered { color: #0f172a; line-height: 38px; padding-left: 2px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; right: 6px; }
    </style>

    <div class="page-head">
        <div>
            <h2>{{ $voucher->exists ? 'Edit ' . $voucher->typeLabel($voucher->type) . ' ' . $voucher->voucher_no : 'Create Voucher' }}</h2>
            <p>IN = payment leni hai, OUT = payment deni hai. Party select karein (Customer, Investor, Staff, Transport ya Supplier).</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('vouchers.index', ['type' => $voucher->type]) }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $voucher->exists ? route('vouchers.update', $voucher) : route('vouchers.store') }}">
                @csrf
                @if($voucher->exists) @method('PUT') @endif

                <input type="hidden" name="party" id="party" value="{{ old('party', $voucher->party) }}">
                <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id', $voucher->customer_id) }}">
                <input type="hidden" name="investor_id" id="investor_id" value="{{ old('investor_id', $voucher->investor_id) }}">
                <input type="hidden" name="staff_id" id="staff_id" value="{{ old('staff_id', request('staff_id')) }}">
                <input type="hidden" name="payment_method" value="{{ old('payment_method', $voucher->payment_method ?? 'Account') }}">

                <div class="field" style="margin-bottom:16px;">
                    <label>Voucher Direction <span class="req">*</span></label>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <label class="dir-option">
                            <input type="radio" name="type" value="receipt" @checked(old('type', $voucher->type) === 'receipt') required>
                            <span>IN &mdash; Receipt <small>(leni hai)</small></span>
                        </label>
                        <label class="dir-option">
                            <input type="radio" name="type" value="payment" @checked(old('type', $voucher->type) === 'payment')>
                            <span>OUT &mdash; Payment <small>(deni hai)</small></span>
                        </label>
                        <label class="dir-option">
                            <input type="radio" name="type" value="journal" @checked(old('type', $voucher->type) === 'journal')>
                            <span>Journal <small>(adjustment)</small></span>
                        </label>
                        <label class="dir-option">
                            <input type="radio" name="type" value="journal" @checked(false) onclick="document.getElementById('accountLabel').textContent='From (Cash / Bank / Source)';">
                            <span>Transfer <small>(Party to Party / Cash ↔ Bank)</small></span>
                        </label>
                    </div>
                </div>

                @php
                    $selectedUnified = old('unified_party');
                    if (! $selectedUnified) {
                        if ($voucher->customer_id) $selectedUnified = 'customer:' . $voucher->customer_id;
                        elseif ($voucher->investor_id) $selectedUnified = 'investor:' . $voucher->investor_id;
                        elseif (request('staff_id')) $selectedUnified = 'staff:' . request('staff_id');
                        elseif ($voucher->party) {
                            $matchTr = $transporters->first(fn ($t) => strtolower($t['name']) === strtolower($voucher->party));
                            $matchSt = $staffMembers->first(fn ($s) => strtolower($s->name) === strtolower($voucher->party));
                            $matchSl = $shippingLines->first(fn ($s) => strtolower($s->name) === strtolower($voucher->party));
                            $matchIns = isset($insuranceCompanies) ? $insuranceCompanies->first(fn ($i) => strtolower($i->name) === strtolower($voucher->party)) : null;
                            $matchAcc = $accounts->first(fn ($a) => strtolower($a->title) === strtolower($voucher->party));
                            if ($matchTr) $selectedUnified = 'transport:' . $matchTr['name'];
                            elseif ($matchSt) $selectedUnified = 'staff:' . $matchSt->id;
                            elseif ($matchSl) $selectedUnified = 'shipline:' . $matchSl->name;
                            elseif ($matchIns) $selectedUnified = 'insurance:' . $matchIns->name;
                            elseif ($matchAcc) $selectedUnified = 'account:' . $matchAcc->title;
                        }
                    }
                @endphp

                <div class="form-grid cols-3">
                    <div class="field">
                        <label for="voucher_date">Voucher Date <span class="req">*</span></label>
                        <input type="date" id="voucher_date" name="voucher_date" required value="{{ old('voucher_date', $voucher->voucher_date ? \Illuminate\Support\Carbon::parse($voucher->voucher_date)->toDateString() : now()->toDateString()) }}">
                    </div>

                    <div class="field">
                        <label for="account_id"><span id="accountLabel">Pay From Account</span></label>
                        <select id="account_id" name="account_id">
                            <option value="">-- Select Account --</option>
                            @foreach($accounts as $a)
                                <option value="{{ $a->id }}" @selected(old('account_id', $voucher->account_id) == $a->id)>{{ $a->code }} – {{ $a->title }}@if($a->category) ({{ $a->category->name }})@endif</option>
                            @endforeach
                        </select>
                        @if($accounts->isEmpty())
                            <div class="muted small">Pehle <a class="link" href="{{ route('accounts.index') }}">Chart of Accounts</a> me account add karein.</div>
                        @endif
                    </div>

                    <div class="field">
                        <label for="unified_party">Party (Customer / Investor / Staff / Transport) <span class="req">*</span></label>
                        <select id="unified_party" name="unified_party" required>
                            <option value="">-- Select Party --</option>
                            @if($customers->count())
                                <optgroup label="Customers">
                                    @foreach($customers as $c)
                                        <option value="customer:{{ $c->id }}" data-type="customer" data-id="{{ $c->id }}" data-name="{{ $c->name }}" @selected($selectedUnified === 'customer:' . $c->id)>
                                            {{ $c->name }} — Out: {{ pkr($c->outstanding ?? 0) }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($investors->count())
                                <optgroup label="Investors">
                                    @foreach($investors as $inv)
                                        <option value="investor:{{ $inv->id }}" data-type="investor" data-id="{{ $inv->id }}" data-name="{{ $inv->name }}" @selected($selectedUnified === 'investor:' . $inv->id)>
                                            {{ $inv->name }} — Out: {{ pkr($inv->outstanding ?? 0) }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($staffMembers->count())
                                <optgroup label="Staff Members">
                                    @foreach($staffMembers as $st)
                                        <option value="staff:{{ $st->id }}" data-type="staff" data-id="{{ $st->id }}" data-name="{{ $st->name }}" @selected($selectedUnified === 'staff:' . $st->id)>
                                            {{ $st->name }} ({{ $st->emp_no }}) — Out: {{ pkr($st->outstanding ?? 0) }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($transporters->count())
                                <optgroup label="Transport Companies">
                                    @foreach($transporters as $tr)
                                        <option value="transport:{{ $tr['name'] }}" data-type="transport" data-id="" data-name="{{ $tr['name'] }}" @selected($selectedUnified === 'transport:' . $tr['name'])>
                                            {{ $tr['name'] }} — Out: {{ pkr($tr['outstanding'] ?? 0) }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($shippingLines->count())
                                <optgroup label="Suppliers / Shipping Lines">
                                    @foreach($shippingLines as $sl)
                                        <option value="shipline:{{ $sl->name }}" data-type="shipline" data-id="" data-name="{{ $sl->name }}" @selected($selectedUnified === 'shipline:' . $sl->name)>
                                            {{ $sl->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if(isset($insuranceCompanies) && $insuranceCompanies->count())
                                <optgroup label="Insurance Companies">
                                    @foreach($insuranceCompanies as $ic)
                                        <option value="insurance:{{ $ic->name }}" data-type="insurance" data-id="" data-name="{{ $ic->name }}" @selected($selectedUnified === 'insurance:' . $ic->name)>
                                            {{ $ic->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($accounts->count())
                                <optgroup label="Accounts / Personal (Drawings)">
                                    @foreach($accounts as $acc)
                                        <option value="account:{{ $acc->title }}" data-type="account" data-id="" data-name="{{ $acc->title }}" @selected($selectedUnified === 'account:' . $acc->title)>
                                            {{ $acc->title }}@if($acc->category) ({{ $acc->category->name }})@endif
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>

                    <div class="field">
                        <label for="amount_display">Amount (PKR) <span class="req">*</span></label>
                        <input type="text" id="amount_display" inputmode="decimal" autocomplete="off" required value="{{ old('amount', $voucher->amount) !== null && old('amount', $voucher->amount) !== '' ? number_format((float) old('amount', $voucher->amount), 2, '.', ',') : '' }}" placeholder="e.g. 25,000">
                        <input type="hidden" id="amount" name="amount" value="{{ old('amount', $voucher->amount) }}">
                    </div>

                    <div class="field">
                        <label for="job_order_id">Job Order (optional)</label>
                        <select id="job_order_id" name="job_order_id">
                            <option value="">-- General Voucher --</option>
                            @foreach($orders as $o)
                                <option value="{{ $o->id }}" @selected(old('job_order_id', $voucher->job_order_id) == $o->id)>{{ $o->order_no }} – {{ $o->customer->name ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="reference">Reference / Cheque No. (optional)</label>
                        <input type="text" id="reference" name="reference" value="{{ old('reference', $voucher->reference) }}" placeholder="Cheque no, bank ref, receipt no...">
                    </div>

                    <div class="field col-3">
                        <label for="description">Description</label>
                        <input type="text" id="description" name="description" value="{{ old('description', $voucher->description) }}" placeholder="e.g. Transport fare settlement against JO-0001">
                    </div>
                </div>

                <div class="form-actions">
                    <a href="{{ route('vouchers.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $voucher->exists ? 'Update Voucher' : 'Save Voucher' }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const types = document.querySelectorAll('input[name="type"]');
            const accountLabel = document.getElementById('accountLabel');
            const unified = document.getElementById('unified_party');
            const party = document.getElementById('party');
            const customerId = document.getElementById('customer_id');
            const investorId = document.getElementById('investor_id');
            const staffId = document.getElementById('staff_id');

            function currentType() {
                const checked = document.querySelector('input[name="type"]:checked');
                return checked ? checked.value : 'receipt';
            }

            function syncType() {
                const type = currentType();
                accountLabel.textContent = type === 'payment' ? 'Pay From Account' : (type === 'journal' ? 'Account (Journal)' : 'Receive In Account');
            }

            function syncParty() {
                const opt = unified.options[unified.selectedIndex];
                if (!opt || !opt.value) {
                    party.value = '';
                    customerId.value = '';
                    investorId.value = '';
                    staffId.value = '';
                    return;
                }
                const pType = opt.dataset.type || '';
                const pId = opt.dataset.id || '';
                const pName = opt.dataset.name || '';
                party.value = pName;
                customerId.value = pType === 'customer' ? pId : '';
                investorId.value = pType === 'investor' ? pId : '';
                staffId.value = pType === 'staff' ? pId : '';
            }

            types.forEach(t => t.addEventListener('change', syncType));
            unified.addEventListener('change', syncParty);
            syncType();
            syncParty();

            // Live comma formatting + clear-on-click for Amount (PKR)
            const amountDisplay = document.getElementById('amount_display');
            const amountRaw = document.getElementById('amount');
            function formatCommas(str) {
                const cleaned = String(str).replace(/[^0-9.]/g, '');
                if (!cleaned) return { display: '', raw: '' };
                const parts = cleaned.split('.');
                const intPart = parts[0].replace(/^0+(?=\d)/, '');
                const formattedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                const decPart = parts.length > 1 ? parts[1].slice(0, 2) : null;
                return {
                    display: decPart !== null ? formattedInt + '.' + decPart : formattedInt,
                    raw: decPart !== null ? (intPart || '0') + '.' + decPart : intPart,
                };
            }
            if (amountDisplay && amountRaw) {
                amountDisplay.addEventListener('focus', function () {
                    if (this.value !== '') {
                        this.dataset.prevDisplay = this.value;
                        this.dataset.prevRaw = amountRaw.value;
                        this.value = '';
                        amountRaw.value = '';
                    }
                });
                amountDisplay.addEventListener('input', function () {
                    const res = formatCommas(this.value);
                    this.value = res.display;
                    amountRaw.value = res.raw;
                });
                amountDisplay.addEventListener('blur', function () {
                    if (this.value === '' && this.dataset.prevDisplay) {
                        this.value = this.dataset.prevDisplay;
                        amountRaw.value = this.dataset.prevRaw || '';
                    }
                });
                amountDisplay.closest('form')?.addEventListener('submit', function () {
                    const res = formatCommas(amountDisplay.value);
                    amountRaw.value = res.raw;
                });
            }
        })();
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        if (window.jQuery && $.fn.select2) {
            $('#unified_party').select2({ placeholder: '-- Search & Select Party --', allowClear: true, width: '100%' })
                .on('change', function () {
                    this.dispatchEvent(new Event('change'));
                });
            $('#job_order_id').select2({ placeholder: '-- General Voucher --', allowClear: true, width: '100%' });
            $('#account_id').select2({ placeholder: '-- Select Account --', allowClear: true, width: '100%' });
        }
    </script>
@endsection
