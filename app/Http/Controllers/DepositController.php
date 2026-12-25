<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\InvestorTransaction;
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

    public function emptyReturns(Request $request)
    {
        $query = SecurityDeposit::with(['shippingLine', 'jobOrder.customer', 'investor'])
            ->orderByRaw('empty_return_date IS NULL DESC')
            ->orderByDesc('deposit_date');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('deposit_no', 'like', "%{$q}%")
                    ->orWhere('container_no', 'like', "%{$q}%")
                    ->orWhereHas('jobOrder', fn ($j) => $j->where('order_no', 'like', "%{$q}%"));
            });
        }

        $deposits = $query->paginate(15)->withQueryString();
        return view('deposits.empty_returns', compact('deposits'));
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
            'investors' => Investor::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['deposit_no'] = next_number(SecurityDeposit::class, 'deposit_no', 'SD');
        $data['created_by'] = auth()->id();
        $data['status'] = 'pending';

        $data['paid_by'] = $data['paid_by'] ?? 'office';
        $pct = (float) ($data['investor_commission_pct'] ?? 0);
        $data['investor_commission_pct'] = $pct;
        $data['investor_commission_amount'] = $data['paid_by'] === 'investor'
            ? round((float) $data['deposit_amount'] * $pct / 100, 2)
            : 0;
        if ($data['paid_by'] !== 'investor') {
            $data['investor_id'] = null;
        }

        $deposit = SecurityDeposit::create($data);

        if ($deposit->paid_by === 'investor' && $deposit->investor_id) {
            InvestorTransaction::create([
                'investor_id' => $deposit->investor_id,
                'type' => 'investment',
                'amount' => $deposit->deposit_amount,
                'txn_date' => $deposit->deposit_date,
                'notes' => "Security Deposit {$deposit->deposit_no} (Commission: {$pct}% / " . pkr($deposit->investor_commission_amount) . ')',
                'created_by' => auth()->id(),
            ]);
        }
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
            'investors' => Investor::orderBy('name')->get(),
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

    public function applyRefund(Request $request, SecurityDeposit $deposit)
    {
        $data = $request->validate([
            'empty_return_date' => ['required', 'date'],
            'application_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $totalDays = \Illuminate\Support\Carbon::parse($deposit->deposit_date)
            ->diffInDays(\Illuminate\Support\Carbon::parse($data['empty_return_date']), false);
        $detentionDays = max(0, (int) $totalDays - (int) ($deposit->free_days ?? 0));
        $detentionAmount = round($detentionDays * (float) ($deposit->detention_rate_per_day ?? 0), 2);

        $deposit->update([
            'empty_return_date' => $data['empty_return_date'],
            'detention_days' => $detentionDays,
            'detention_amount' => $detentionAmount,
            'application_sent_at' => now(),
            'application_note' => $data['application_note'] ?? null,
        ]);

        $lineEmail = $deposit->shippingLine->email ?? null;
        if ($lineEmail) {
            $netRefund = max(0, (float) $deposit->deposit_amount - $detentionAmount);
            $body = "Security Deposit Refund Application\n"
                . "Deposit No: {$deposit->deposit_no}\n"
                . "Container No: {$deposit->container_no}\n"
                . "Empty Return Date: {$data['empty_return_date']}\n"
                . "Deposit Amount: " . pkr($deposit->deposit_amount) . "\n"
                . "Detention ({$detentionDays} days): " . pkr($detentionAmount) . "\n"
                . "Expected Refund: " . pkr($netRefund) . "\n"
                . ($data['application_note'] ? "Note: {$data['application_note']}\n" : '');

            \Illuminate\Support\Facades\Mail::raw($body, function ($m) use ($lineEmail, $deposit) {
                $m->to($lineEmail)->subject("Deposit Refund Application - {$deposit->deposit_no} ({$deposit->container_no})");
            });
        }

        log_activity('deposit', "Refund application sent to shipline for {$deposit->deposit_no}");

        return redirect()->route('deposits.show', $deposit)->with('success', 'Shipline ko refund application aur notification bhej di gayi.');
    }

    public function refund(Request $request, SecurityDeposit $deposit)
    {
        $data = $request->validate([
            'empty_return_date' => ['required', 'date'],
            'refund_date' => ['nullable', 'date'],
            'refund_amount' => ['required', 'numeric', 'min:0', 'max:' . (float) $deposit->deposit_amount],
            'refund_collected_by' => ['nullable', 'in:office,self_investor'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'deduction_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $deposit->fill($data);
        $totalDays = \Illuminate\Support\Carbon::parse($deposit->deposit_date)
            ->diffInDays(\Illuminate\Support\Carbon::parse($data['empty_return_date']), false);
        $deposit->detention_days = max(0, (int) $totalDays - (int) ($deposit->free_days ?? 0));
        $deposit->detention_amount = round($deposit->detention_days * (float) ($deposit->detention_rate_per_day ?? 0), 2);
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

        $deposit->refund_collected_by = $data['refund_collected_by'] ?? 'office';
        $deposit->save();

        if ($deposit->jobOrder) {
            $deposit->jobOrder->update(['status' => 'completed']);
        }

        if ($deposit->refund_collected_by === 'office' && $deposit->paid_by === 'investor' && $deposit->investor_id && $deposit->refund_amount > 0) {
            $invNote = "Deposit Refund Collected by Office ({$deposit->deposit_no})";
            $existingInvTxn = InvestorTransaction::where('type', 'withdrawal')
                ->where('notes', $invNote)
                ->first();
            if ($existingInvTxn) {
                $existingInvTxn->update([
                    'investor_id' => $deposit->investor_id,
                    'amount' => $deposit->refund_amount,
                    'txn_date' => $deposit->refund_date ?? $data['empty_return_date'],
                ]);
            } else {
                InvestorTransaction::create([
                    'investor_id' => $deposit->investor_id,
                    'type' => 'withdrawal',
                    'amount' => $deposit->refund_amount,
                    'txn_date' => $deposit->refund_date ?? $data['empty_return_date'],
                    'notes' => $invNote,
                    'created_by' => auth()->id(),
                ]);
            }
        }

        // If an account is selected and refund is collected by office, add the returned amount back to that Account via Receipt Voucher
        if ($deposit->refund_collected_by === 'office' && $deposit->refund_amount > 0 && ! empty($data['account_id'])) {
            $partyName = $deposit->shippingLine?->name ?: ($deposit->investor?->name ?: 'Deposit Refund');
            $refundDate = $deposit->refund_date ?? $data['empty_return_date'];
            $existingVoucher = \App\Models\Voucher::where('type', 'receipt')
                ->where('reference', $deposit->deposit_no)
                ->first();

            $vPayload = [
                'voucher_date' => $refundDate,
                'party' => $partyName,
                'account_id' => $data['account_id'],
                'job_order_id' => $deposit->job_order_id,
                'investor_id' => $deposit->investor_id,
                'amount' => $deposit->refund_amount,
                'payment_method' => 'Account',
                'reference' => $deposit->deposit_no,
                'description' => "Refund / Return received for {$deposit->deposit_no}",
            ];

            if ($existingVoucher) {
                $existingVoucher->update($vPayload);
            } else {
                $lastNo = \App\Models\Voucher::where('type', 'receipt')->pluck('voucher_no')
                    ->map(fn ($no) => (int) preg_replace('/\D+/', '', (string) $no))->max() ?? 0;
                $vNo = 'RV-' . str_pad((string) ($lastNo + 1), 4, '0', STR_PAD_LEFT);
                \App\Models\Voucher::create($vPayload + [
                    'voucher_no' => $vNo,
                    'type' => 'receipt',
                    'created_by' => auth()->id(),
                ]);
            }
        }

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
            'paid_by' => ['nullable', 'in:office,investor'],
            'investor_id' => ['nullable', 'exists:investors,id'],
            'investor_commission_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'free_days' => ['nullable', 'integer', 'min:0'],
            'detention_rate_per_day' => ['nullable', 'numeric', 'min:0'],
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
        $deposit->refund_collected_by = $data['refund_collected_by'] ?? 'office';
        $deposit->save();

        if ($deposit->jobOrder) {
            $deposit->jobOrder->update(['status' => 'completed']);
        }

        if ($deposit->refund_collected_by === 'office' && $deposit->paid_by === 'investor' && $deposit->investor_id && $deposit->refund_amount > 0) {
            $invNote = "Deposit Refund Collected by Office ({$deposit->deposit_no})";
            $existingInvTxn = InvestorTransaction::where('type', 'withdrawal')
                ->where('notes', $invNote)
                ->first();
            if ($existingInvTxn) {
                $existingInvTxn->update([
                    'investor_id' => $deposit->investor_id,
                    'amount' => $deposit->refund_amount,
                    'txn_date' => $deposit->refund_date ?? $data['empty_return_date'],
                ]);
            } else {
                InvestorTransaction::create([
                    'investor_id' => $deposit->investor_id,
                    'type' => 'withdrawal',
                    'amount' => $deposit->refund_amount,
                    'txn_date' => $deposit->refund_date ?? $data['empty_return_date'],
                    'notes' => $invNote,
                    'created_by' => auth()->id(),
                ]);
            }
        }

        // If an account is selected and refund is collected by office, add the returned amount back to that Account via Receipt Voucher
        if ($deposit->refund_collected_by === 'office' && $deposit->refund_amount > 0 && ! empty($data['account_id'])) {
            $partyName = $deposit->shippingLine?->name ?: ($deposit->investor?->name ?: 'Deposit Refund');
            $refundDate = $deposit->refund_date ?? $data['empty_return_date'];
            $existingVoucher = \App\Models\Voucher::where('type', 'receipt')
                ->where('reference', $deposit->deposit_no)
                ->first();

            $vPayload = [
                'voucher_date' => $refundDate,
                'party' => $partyName,
                'account_id' => $data['account_id'],
                'job_order_id' => $deposit->job_order_id,
                'investor_id' => $deposit->investor_id,
                'amount' => $deposit->refund_amount,
                'payment_method' => 'Account',
                'reference' => $deposit->deposit_no,
                'description' => "Refund / Return received for {$deposit->deposit_no}",
            ];

            if ($existingVoucher) {
                $existingVoucher->update($vPayload);
            } else {
                $lastNo = \App\Models\Voucher::where('type', 'receipt')->pluck('voucher_no')
                    ->map(fn ($no) => (int) preg_replace('/\D+/', '', (string) $no))->max() ?? 0;
                $vNo = 'RV-' . str_pad((string) ($lastNo + 1), 4, '0', STR_PAD_LEFT);
                \App\Models\Voucher::create($vPayload + [
                    'voucher_no' => $vNo,
                    'type' => 'receipt',
                    'created_by' => auth()->id(),
                ]);
            }
        }
    }
}
