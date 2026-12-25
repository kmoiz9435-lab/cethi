@extends('layouts.app')

@section('title', 'Deposit ' . $deposit->deposit_no)

@section('content')
    @php
        $canEdit = auth()->user()->canEdit();
    @endphp
    <div class="page-head">
        <div>
            <h2>Deposit {{ $deposit->deposit_no }} {!! status_badge($deposit->status) !!}</h2>
            <p>{{ $deposit->shippingLine->name ?? '-' }} · Container {{ $deposit->container_no }} · {{ fmt_date($deposit->deposit_date) }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('deposits.index') }}" class="btn btn-outline">Back</a>
            <a href="{{ route('deposits.print', $deposit) }}" target="_blank" class="btn btn-outline">@include('partials.icon', ['name' => 'print']) Print Receipt</a>
            @if($canEdit)
                <a href="{{ route('deposits.edit', $deposit) }}" class="btn btn-primary">@include('partials.icon', ['name' => 'edit']) Edit</a>
                <form class="inline" method="POST" action="{{ route('deposits.destroy', $deposit) }}" data-confirm="Deposit {{ $deposit->deposit_no }} delete karna hai?">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger" type="submit">@include('partials.icon', ['name' => 'trash']) Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><div class="label">Deposit Amount</div><div class="value">{{ pkr($deposit->deposit_amount) }}</div><div class="sub">{{ fmt_date($deposit->deposit_date) }} ko jama</div></div>
        <div class="stat"><div class="label">Refund Received</div><div class="value v-green">{{ pkr($deposit->refund_amount) }}</div><div class="sub">{{ $deposit->refund_date ? fmt_date($deposit->refund_date) : 'Abhi nahi mila' }}</div></div>
        <div class="stat"><div class="label">Outstanding</div><div class="value {{ $deposit->outstanding() > 0 ? 'v-red' : 'v-green' }}">{{ pkr($deposit->outstanding()) }}</div><div class="sub">{{ $deposit->outstanding() > 0 ? 'Shipping line se wapas lena hai' : 'Koi baqi nahi' }}</div></div>
        <div class="stat"><div class="label">Deducted / Loss</div><div class="value v-gold">{{ pkr($deposit->deduction()) }}</div><div class="sub">{{ $deposit->deduction_reason ?: 'Line ki koi kataan' }}</div></div>
    </div>

    <div class="two-col">
        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'deposits']) Deposit Details</div>
            </div>
            <div class="card-body">
                <div class="dl">
                    <div class="dl-item">
                        <div class="dt">Shipping Line</div>
                        <div class="dd">{{ $deposit->shippingLine->name ?? '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Container No.</div>
                        <div class="dd">{{ $deposit->container_no }} @if($deposit->container_size)<span class="muted">({{ $deposit->container_size }})</span>@endif</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Job Order</div>
                        <div class="dd">
                            @if($deposit->jobOrder)
                                <a class="link" href="{{ route('job-orders.show', $deposit->jobOrder) }}">{{ $deposit->jobOrder->order_no }}</a>
                            @else
                                -
                            @endif
                        </div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Customer</div>
                        <div class="dd">
                            @if($deposit->jobOrder && $deposit->jobOrder->customer)
                                <a class="link" href="{{ route('customers.show', $deposit->jobOrder->customer) }}">{{ $deposit->jobOrder->customer->name }}</a>
                            @else
                                -
                            @endif
                        </div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Deposit Date</div>
                        <div class="dd">{{ fmt_date($deposit->deposit_date) }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Status</div>
                        <div class="dd">{!! status_badge($deposit->status) !!}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Empty Return Date</div>
                        <div class="dd">{{ $deposit->empty_return_date ? fmt_date($deposit->empty_return_date) : '-' }}</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Free Days / Detention Rate</div>
                        <div class="dd">{{ $deposit->free_days ?? 0 }} days @ {{ pkr($deposit->detention_rate_per_day ?? 0) }}/day</div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Return Status / Detention</div>
                        @php
                            $freeDaysVal = (int) ($deposit->free_days ?? $deposit->jobOrder?->free_days ?? 0);
                            $baseDate = $deposit->jobOrder?->vessel_eta ?? $deposit->deposit_date;
                            $lateDaysVal = (int) ($deposit->detention_days ?? 0);
                            if ($lateDaysVal === 0 && $deposit->empty_return_date && $baseDate && $freeDaysVal > 0) {
                                $due = \Illuminate\Support\Carbon::parse($baseDate)->addDays($freeDaysVal);
                                $ret = \Illuminate\Support\Carbon::parse($deposit->empty_return_date);
                                if ($ret->gt($due)) {
                                    $lateDaysVal = $due->diffInDays($ret);
                                }
                            }
                        @endphp
                        <div class="dd">
                            @if($lateDaysVal > 0)
                                <span class="badge badge-red">Late by {{ $lateDaysVal }} days</span>
                            @elseif($deposit->empty_return_date)
                                <span class="badge badge-green">On Time</span>
                            @else
                                <span class="badge badge-gray">Pending Return</span>
                            @endif
                            ({{ pkr($deposit->detention_amount ?? 0) }})
                        </div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Arrival at Port / Detention Start</div>
                        <div class="dd">
                            {{ $deposit->jobOrder?->vessel_eta ? fmt_date($deposit->jobOrder->vessel_eta) : '-' }}
                            @if($deposit->jobOrder?->vessel_eta && $freeDaysVal > 0)
                                &rarr; Detention Start: <strong>{{ fmt_date(\Illuminate\Support\Carbon::parse($deposit->jobOrder->vessel_eta)->addDays($freeDaysVal)) }}</strong>
                            @endif
                        </div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Paid By (Source)</div>
                        <div class="dd">
                            @if(($deposit->paid_by ?? 'office') === 'investor' && $deposit->investor)
                                <span style="color:#0f766e;font-weight:700;">Investor: {{ $deposit->investor->name }}</span>
                                ({{ $deposit->investor_commission_pct ?? 0 }}% / {{ pkr($deposit->investor_commission_amount ?? 0) }})
                            @else
                                <span style="font-weight:700;">Office</span>
                            @endif
                        </div>
                    </div>
                    <div class="dl-item">
                        <div class="dt">Refund Date</div>
                        <div class="dd">{{ $deposit->refund_date ? fmt_date($deposit->refund_date) : '-' }}</div>
                    </div>
                    <div class="dl-item full">
                        <div class="dt">Deduction Reason</div>
                        <div class="dd">{{ $deposit->deduction_reason ?: '-' }}</div>
                    </div>
                    <div class="dl-item full">
                        <div class="dt">Remarks</div>
                        <div class="dd">{{ $deposit->remarks ?: '-' }}</div>
                    </div>
                </div>

                <div class="alert alert-info" style="margin:16px 0 0">
                    <span>
                        <b>Flow:</b> 1) Deposit diya → <b>Pending</b> &nbsp;→&nbsp; 2) Empty container wapas + refund mila → <b>Empty Return / Refund</b> record karein → status khud <b>Refunded / Partial / Deducted</b> ho jayega.
                    </span>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom:16px">
            <div class="card-head">
                <div class="card-title">Shipline Refund Application</div>
            </div>
            <div class="card-body">
                @if($deposit->application_sent_at)
                    <div class="alert alert-success" style="margin:0">
                        <span>
                            <b>Application Sent:</b> {{ \Illuminate\Support\Carbon::parse($deposit->application_sent_at)->format('d M Y, h:i A') }}
                            @if($deposit->shippingLine->email ?? null) ({{ $deposit->shippingLine->email }}) @endif
                            @if($deposit->application_note) — <i>{{ $deposit->application_note }}</i> @endif
                        </span>
                    </div>
                @elseif(in_array(auth()->user()->role, ['admin', 'accountant']))
                    <form method="POST" action="{{ route('deposits.apply-refund', $deposit) }}">
                        @csrf
                        <div class="form-grid">
                            <div class="field">
                                <label for="app_empty_return_date">Empty Container Return Date <span class="req">*</span></label>
                                <input type="date" id="app_empty_return_date" name="empty_return_date" required value="{{ old('empty_return_date', $deposit->empty_return_date ? \Illuminate\Support\Carbon::parse($deposit->empty_return_date)->toDateString() : now()->toDateString()) }}">
                            </div>
                            <div class="field">
                                <label for="application_note">Application Note (optional)</label>
                                <input type="text" id="application_note" name="application_note" value="{{ old('application_note') }}" placeholder="e.g. Container returned, please process refund">
                            </div>
                        </div>
                        <div class="form-actions" style="margin-top:12px">
                            <button type="submit" class="btn btn-dark">Send Refund Application to Shipline</button>
                        </div>
                    </form>
                @else
                    <p style="color:#6b7280;margin:0">Application abhi shipline ko nahi bheji gayi.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-title">@include('partials.icon', ['name' => 'wallet-in']) Empty Return / Refund</div>
            </div>
            <div class="card-body">
                @if($canEdit)
                    <form method="POST" action="{{ route('deposits.refund', $deposit) }}">
                        @csrf
                        <div class="form-grid">
                            <div class="field">
                                <label for="empty_return_date">Empty Container Return Date <span class="req">*</span></label>
                                <input type="date" id="empty_return_date" name="empty_return_date" required value="{{ old('empty_return_date', $deposit->empty_return_date ? \Illuminate\Support\Carbon::parse($deposit->empty_return_date)->toDateString() : '') }}">
                            </div>
                            <div class="field">
                                <label for="refund_date">Refund Received Date</label>
                                <input type="date" id="refund_date" name="refund_date" value="{{ old('refund_date', $deposit->refund_date ? \Illuminate\Support\Carbon::parse($deposit->refund_date)->toDateString() : '') }}">
                            </div>
                            <div class="field">
                                <label for="late_days_input">Late Days</label>
                                <input type="number" id="late_days_input" min="0" step="1" value="{{ $lateDaysVal ?? 0 }}" placeholder="e.g. 5">
                            </div>
                            <div class="field">
                                <label for="per_day_rate_input">Per Day Rate (PKR)</label>
                                <input type="number" id="per_day_rate_input" min="0" step="0.01" value="{{ (float) ($deposit->detention_rate_per_day ?? 0) }}" placeholder="e.g. 2000">
                            </div>
                            <div class="field">
                                <label for="deduction_amount_input">Deduction Amount (PKR)</label>
                                <input type="number" id="deduction_amount_input" min="0" max="{{ (float) $deposit->deposit_amount }}" step="0.01" value="{{ max(0, (float) $deposit->deposit_amount - (float) ($deposit->refund_amount ?? $deposit->deposit_amount)) }}" placeholder="e.g. 20000">
                                <div class="hint">Jitna deduction kat raha hai wo likhein (e.g. 20,000) — Refund khud calculate ho jayega.</div>
                            </div>
                            <div class="field">
                                <label for="refund_amount">Refund Amount Received (PKR) <span class="req">*</span></label>
                                <input type="number" id="refund_amount" name="refund_amount" min="0" max="{{ (float) $deposit->deposit_amount }}" step="0.01" required value="{{ old('refund_amount', $deposit->refund_amount) }}">
                            </div>
                            <div class="field">
                                <label for="refund_collected_by">Refund Collected By</label>
                                <select id="refund_collected_by" name="refund_collected_by">
                                    <option value="office" @selected(old('refund_collected_by', $deposit->refund_collected_by ?? 'office') === 'office')>Collection from Office</option>
                                    <option value="self_investor" @selected(old('refund_collected_by', $deposit->refund_collected_by) === 'self_investor')>Self Investor (No Ledger Entry)</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="refund_account_id">Add Back To Account (Return / Refund)</label>
                                <select id="refund_account_id" name="account_id">
                                    <option value="">-- Select Account (Optional) --</option>
                                    @foreach(\App\Models\Account::where('is_active', true)->orderBy('code')->get() as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->code }} – {{ $acc->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field col-2">
                                <label for="deduction_reason">Deduction Reason (agar kuch kata)</label>
                                <input type="text" id="deduction_reason" name="deduction_reason" value="{{ old('deduction_reason', $deposit->deduction_reason) }}" placeholder="e.g. Cleaning charges, damage, detention...">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Record Refund &amp; Update Status</button>
                        </div>
                        <input type="hidden" id="deposit_amount_view" data-amount="{{ (float) $deposit->deposit_amount }}">
                    </form>
                    <script>
                        (function () {
                            const total = parseFloat(document.getElementById('deposit_amount_view')?.dataset.amount || 0);
                            const dedInput = document.getElementById('deduction_amount_input');
                            const refInput = document.getElementById('refund_amount');
                            if (!dedInput || !refInput) return;

                            const lateInput = document.getElementById('late_days_input');
                            const rateInput = document.getElementById('per_day_rate_input');
                            const calcLate = () => {
                                const days = parseFloat(lateInput?.value || 0) || 0;
                                const rate = parseFloat(rateInput?.value || 0) || 0;
                                if (days > 0 && rate > 0) {
                                    const ded = Math.min(total, days * rate);
                                    dedInput.value = ded.toFixed(2);
                                    refInput.value = Math.max(0, total - ded).toFixed(2);
                                }
                            };
                            lateInput?.addEventListener('input', calcLate);
                            rateInput?.addEventListener('input', calcLate);

                            dedInput.addEventListener('input', () => {
                                const ded = Math.min(total, Math.max(0, parseFloat(dedInput.value || 0)));
                                refInput.value = (total - ded).toFixed(2);
                            });
                            refInput.addEventListener('input', () => {
                                const ref = Math.min(total, Math.max(0, parseFloat(refInput.value || 0)));
                                dedInput.value = (total - ref).toFixed(2);
                            });
                        })();
                    </script>
                @else
                    <div class="dl" style="grid-template-columns:1fr">
                        <div class="dl-item"><div class="dt">Empty Return Date</div><div class="dd">{{ $deposit->empty_return_date ? fmt_date($deposit->empty_return_date) : '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Refund Date</div><div class="dd">{{ $deposit->refund_date ? fmt_date($deposit->refund_date) : '-' }}</div></div>
                        <div class="dl-item"><div class="dt">Refund Amount</div><div class="dd">{{ pkr($deposit->refund_amount) }}</div></div>
                        <div class="dl-item" style="border-bottom:none"><div class="dt">Deduction Reason</div><div class="dd">{{ $deposit->deduction_reason ?: '-' }}</div></div>
                    </div>
                    <p class="muted small" style="margin-top:10px">Refund record karne ke liye Admin ya Accountant se rabta karein.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
