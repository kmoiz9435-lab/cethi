@extends('layouts.app')

@section('title', 'Batch Edit Expenses')

@section('content')
    <div class="page-head">
        <div>
            <h2>Batch Edit Expense Voucher</h2>
            <p>Ek hi screen par multiple expense rows edit aur update karein.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('expenses.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body p0">
            <form method="POST" action="{{ route('expenses.batch-update') }}">
                @csrf
                @method('PUT')
                <div class="table-wrap">
                    <table class="tbl">
                        <thead>
                        <tr>
                            <th>Expense #</th>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Job Order</th>
                            <th>Staff</th>
                            <th class="text-end">Amount (PKR)</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($items as $i => $item)
                            <tr>
                                <td class="strong nowrap">
                                    {{ $item->expense_no }}
                                    <input type="hidden" name="items[{{ $i }}][id]" value="{{ $item->id }}">
                                </td>
                                <td>
                                    <input type="date" name="items[{{ $i }}][expense_date]" value="{{ $item->expense_date ? \Illuminate\Support\Carbon::parse($item->expense_date)->toDateString() : '' }}" style="min-width:130px;">
                                </td>
                                <td>
                                    <select name="items[{{ $i }}][category]" style="min-width:140px;">
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat }}" @selected($item->category === $cat)>{{ $cat }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $i }}][description]" value="{{ $item->description }}" style="min-width:160px;">
                                </td>
                                <td>
                                    <select name="items[{{ $i }}][job_order_id]" style="min-width:140px;">
                                        <option value="">— None —</option>
                                        @foreach($orders as $o)
                                            <option value="{{ $o->id }}" @selected($item->job_order_id == $o->id)>{{ $o->order_no }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select name="items[{{ $i }}][staff_id]" style="min-width:130px;">
                                        <option value="">— None —</option>
                                        @foreach($staffMembers as $s)
                                            <option value="{{ $s->id }}" @selected($item->staff_id == $s->id)>{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" inputmode="decimal" data-comma-num="1" class="be-amt text-end" name="items[{{ $i }}][amount]" value="{{ number_format((float) $item->amount, 0) }}" style="min-width:120px;text-align:right;">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">Edit karne ke liye koi expense row nahi mili.</td></tr>
                        @endforelse
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="6" class="text-end strong">Total Amount</td>
                            <td class="text-end num strong" id="be-total">PKR 0</td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
                @if($items->count())
                    <div class="form-actions" style="padding:14px 18px;border-top:1px solid #e2e8f0;display:flex;justify-content:flex-end;gap:8px;">
                        <a href="{{ route('expenses.index') }}" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update All Rows</button>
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
            calcBeTotal();
        })();
    </script>
@endsection
