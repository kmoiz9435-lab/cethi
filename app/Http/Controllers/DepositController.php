<?php

namespace App\Http\Controllers;

use App\Models\JobOrder;
use App\Models\SecurityDeposit;
use App\Models\ShippingLine;
use Illuminate\Http\Request;

class DepositController extends Controller
{
    public function index(Request $request)
    {
        $query = SecurityDeposit::with(['shippingLine', 'jobOrder.customer']);

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('deposit_no', 'like', "%{$q}%")
                    ->orWhere('container_no', 'like', "%{$q}%")
                    ->orWhereHas('shippingLine', fn ($l) => $l->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('jobOrder.customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('line')) {
            $query->where('shipping_line_id', $request->line);
        }

        $deposits = $query->orderByDesc('deposit_date')->orderByDesc('id')->paginate(10)->withQueryString();
        $lines = ShippingLine::orderBy('name')->get();
        $totals = SecurityDeposit::totals();

        return view('deposits.index', compact('deposits', 'lines', 'totals'));
    }

    public function create(Request $request)
    {
        return view('deposits.form', [
            'deposit' => new SecurityDeposit([
                'deposit_date' => now()->toDateString(),
                'status' => 'pending',
                'job_order_id' => $request->query('job_order_id'),
            ]),
            'lines' => ShippingLine::orderBy('name')->get(),
            'orders' => JobOrder::with('customer')->orderByDesc('id')->get(),
            'sizes' => ['20ft', '40ft', '40HC', 'Other'],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['deposit_no'] = next_number(SecurityDeposit::class, 'deposit_no', 'SD');
        $data['created_by'] = auth()->id();
        $data['status'] = 'pending';

        $deposit = SecurityDeposit::create($data);
        $line = $deposit->shippingLine->name;
        log_activity('deposit', "Security Deposit {$deposit->deposit_no} of " . pkr($deposit->deposit_amount) . " paid to {$line} (Container {$deposit->container_no})");

        return redirect()->route('deposits.show', $deposit)->with('success', "Deposit {$deposit->deposit_no} record ho gaya.");
    }

    public function show(SecurityDeposit $deposit)
    {
        $deposit->load(['shippingLine', 'jobOrder.customer']);
        return view('deposits.show', compact('deposit'));
    }

    public function edit(SecurityDeposit $deposit)
    {
        return view('deposits.form', [
            'deposit' => $deposit,
            'lines' => ShippingLine::orderBy('name')->get(),
            'orders' => JobOrder::with('customer')->orderByDesc('id')->get(),
            'sizes' => ['20ft', '40ft', '40HC', 'Other'],
        ]);
    }

    public function update(Request $request, SecurityDeposit $deposit)
    {
        $data = $this->validated($request);
        $deposit->update($data);
        $this->syncStatus($deposit);
        log_activity('deposit', "Deposit {$deposit->deposit_no} updated");

        return redirect()->route('deposits.show', $deposit)->with('success', 'Deposit update ho gaya.');
    }

    public function refund(Request $request, SecurityDeposit $deposit)
    {
        $data = $request->validate([
            'empty_return_date' => ['required', 'date'],
            'refund_date' => ['nullable', 'date'],
            'refund_amount' => ['required', 'numeric', 'min:0', 'max:' . (float) $deposit->deposit_amount],
            'deduction_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $deposit->fill($data);
        $deposit->refund_amount = round((float) $data['refund_amount'], 2);
        if (! $deposit->refund_date && $deposit->refund_amount > 0) {
            $deposit->refund_date = $data['empty_return_date'];
        }

        if ($deposit->refund_amount >= (float) $deposit->deposit_amount) {
            $deposit->status = 'refunded';
        } elseif ($deposit->refund_amount > 0) {
            $deposit->status = 'partial';
        } else {
            $deposit->status = 'deducted';
            $deposit->refund_date = $data['refund_date'] ?? $data['empty_return_date'];
        }

        $deposit->save();

        $diff = (float) $deposit->deposit_amount - (float) $deposit->refund_amount;
        $msg = "Deposit {$deposit->deposit_no}: refund " . pkr($deposit->refund_amount) . ' recorded';
        if ($diff > 0) {
            $msg .= ' (deduction ' . pkr($diff) . ')';
        }
        log_activity('deposit', $msg);

        return redirect()->route('deposits.show', $deposit)->with('success', 'Empty return / refund record ho gaya. Status: ' . status_label($deposit->status));
    }

    public function destroy(SecurityDeposit $deposit)
    {
        $no = $deposit->deposit_no;
        $deposit->delete();
        log_activity('deposit', "Deposit {$no} deleted");

        return redirect()->route('deposits.index')->with('success', "Deposit {$no} delete ho gaya.");
    }

    public function print(SecurityDeposit $deposit)
    {
        $deposit->load(['shippingLine', 'jobOrder.customer']);
        return view('deposits.print', compact('deposit'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'shipping_line_id' => ['required', 'exists:shipping_lines,id'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'container_no' => ['required', 'string', 'max:50'],
            'container_size' => ['nullable', 'string', 'max:20'],
            'deposit_amount' => ['required', 'numeric', 'min:0'],
            'deposit_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function syncStatus(SecurityDeposit $deposit): void
    {
        if ($deposit->status === 'pending') {
            return;
        }
        if ((float) $deposit->refund_amount >= (float) $deposit->deposit_amount) {
            $deposit->status = 'refunded';
        } elseif ((float) $deposit->refund_amount > 0) {
            $deposit->status = 'partial';
        } else {
            $deposit->status = 'deducted';
        }
        $deposit->save();
    }
}
