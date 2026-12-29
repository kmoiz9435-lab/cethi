@extends('layouts.app')

@section('title', 'Edit Expense Voucher ' . ($expenseNo ?? ''))

@section('content')
    @php $first = $items->first(); @endphp
    <div class="page-head">
        <div>
            <h2>Edit Expense Voucher {{ $expenseNo ?? '' }}</h2>
            <p>Ek hi screen par voucher ki tamam expense rows edit aur update karein.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('expenses.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('expenses.batch-update') }}">
                @csrf
                @method('PUT')

                <div class="form-grid" style="margin-bottom:16px;">
                    <div class="field">
                        <label for="staff_id">Staff Member</label>
                        <select id="staff_id" name="staff_id">
                            <option value="">-- Office / Direct --</option>
                            @foreach($staffMembers as $s)
                                <option value="{{ $s->id }}" @selected($first?->staff_id == $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="job_order_id">Job Order (Optional)</label>
                        <select id="job_order_id" name="job_order_id">
                            <option value="">-- General / No Job --</option>
                            @foreach($orders as $o)
                                <option value="{{ $o->id }}" @selected($first?->job_order_id == $o->id)>{{ $o->order_no }} – {{ $o->customer->name ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="expense_date">Date <span class="req">*</span></label>
                        <input type="date" id="expense_date" name="expense_date" required value="{{ $first?->expense_date ? \Illuminate\Support\Carbon::parse($first->expense_date)->toDateString() : now()->toDateString() }}">
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="tbl" style="border:1px solid #e2e8f0;">
                        <thead>
                        <tr>
                            <th style="width:42px;">#</th>
                            <th style="width:260px;">Category *</th>
                            <th>Description</th>
                            <th style="width:170px;" class="text-end">Amount (PKR) *</th>
                            <th style="width:54px;" class="text-center">Remove</th>
                        </tr>
                        </thead>
                        <tbody id="be-tbody">
                        @forelse($items as $i => $item)
                            <tr data-id="{{ $item->id }}">
                                <td class="muted">{{ $i + 1 }}<input type="hidden" name="items[{{ $i }}][id]" value="{{ $item->id }}"></td>
                                <td>
                                    <select name="items[{{ $i }}][category]" required style="width:100%;">
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat }}" @selected($item->category === $cat)>{{ $cat }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $i }}][description]" value="{{ $item->description }}" placeholder="e.g. Gate pass, A/O, labour..." style="width:100%;">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0.01" class="be-amt text-end" name="items[{{ $i }}][amount]" value="{{ (float) $item->amount }}" required style="width:100%;text-align:right;">
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-danger btn-sm be-remove-btn" title="Dismiss / Remove">&times;</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty-row">Edit karne ke liye koi expense row nahi mili.</td></tr>
                        @endforelse
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="3" class="text-end strong">Total Amount</td>
                            <td class="text-end num strong" id="be-total">PKR 0</td>
                            <td></td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
                <div id="be-deleted-ids"></div>
                @if($items->count())
                    <div class="form-actions" style="margin-top:16px;">
                        <a href="{{ route('expenses.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Voucher</button>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <script>
        (function () {
            function calcBeTotal() {
                let sum = 0;
                document.querySelectorAll('.be-amt').forEach(el => {
                    sum += parseFloat(String(el.value || '0').replace(/,/g, '')) || 0;
                });
                document.getElementById('be-total').textContent = 'PKR ' + sum.toLocaleString('en-US', {maximumFractionDigits: 2});
            }
            document.addEventListener('input', e => { if (e.target.classList.contains('be-amt')) calcBeTotal(); });
            document.addEventListener('click', e => {
                const btn = e.target.closest('.be-remove-btn');
                if (!btn) return;
                const tr = btn.closest('tr');
                if (!tr) return;
                const id = tr.dataset.id;
                if (id) {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'delete_ids[]';
                    inp.value = id;
                    document.getElementById('be-deleted-ids').appendChild(inp);
                }
                tr.remove();
                calcBeTotal();
            });
            calcBeTotal();
        })();
    </script>
@endsection
