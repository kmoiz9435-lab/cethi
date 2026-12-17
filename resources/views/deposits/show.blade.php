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
                                <label for="refund_amount">Refund Amount Received (PKR) <span class="req">*</span></label>
                                <input type="number" id="refund_amount" name="refund_amount" min="0" max="{{ (float) $deposit->deposit_amount }}" step="0.01" required value="{{ old('refund_amount', $deposit->refund_amount) }}">
                                <div class="hint">Poora refund mila to deposit amount likhein; kuch kata to kam likhein.</div>
                            </div>
                            <div class="field">
                                <label>Difference / Deduction</label>
                                <div style="padding:9px 12px; background:#f7f9fd; border:1px solid #d9e0ec; border-radius:10px; font-weight:800" id="diff_preview">PKR 0</div>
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
