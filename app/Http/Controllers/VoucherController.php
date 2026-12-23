<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Investor;
use App\Models\JobOrder;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);

        $filteredTotal = (float) (clone $query)->sum('amount');
        $vouchers = $query->orderByDesc('voucher_date')->orderByDesc('id')->paginate(10)->withQueryString();

        $receiptTotal = (float) Voucher::where('type', 'receipt')->sum('amount');
        $paymentTotal = (float) Voucher::where('type', 'payment')->sum('amount');
        $journalTotal = (float) Voucher::where('type', 'journal')->sum('amount');
        $receiptCount = Voucher::where('type', 'receipt')->count();
        $paymentCount = Voucher::where('type', 'payment')->count();
        $journalCount = Voucher::where('type', 'journal')->count();

        return view('vouchers.index', compact(
            'vouchers', 'filteredTotal', 'receiptTotal', 'paymentTotal', 'journalTotal', 'receiptCount', 'paymentCount', 'journalCount'
        ));
    }

    public function createJournal()
    {
        return view('accounting.journals.create', [
            'accounts' => Account::orderBy('name')->get(),
            'customers' => Customer::orderBy('name')->get(),
            'investors' => Investor::orderBy('name')->get(),
            'staff' => \App\Models\Staff::orderBy('name')->get(),
            'shippingLines' => \App\Models\ShippingLine::orderBy('name')->get(),
        ]);
    }

    public function storeJournal(Request $request)
    {
        $data = $request->validate([
            'voucher_date' => ['required', 'date'],
            'transfer_type' => ['required', 'string', 'max:60'],
            'from_party' => ['required', 'string', 'max:255'],
            'to_party' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $voucher = Voucher::create([
            'voucher_no' => next_number(Voucher::class, 'voucher_no', 'JV'),
            'type' => 'journal',
            'voucher_date' => $data['voucher_date'],
            'party_name' => "{$data['from_party']} -> {$data['to_party']}",
            'amount' => $data['amount'],
            'method' => $data['transfer_type'],
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        log_activity('voucher', "Journal Voucher {$voucher->voucher_no} ({$data['transfer_type']}): {$voucher->party_name} — " . pkr($voucher->amount));

        return redirect()->route('vouchers.index')->with('success', "Journal Voucher {$voucher->voucher_no} save ho gaya.");
    }

    public function printList(Request $request)
    {
        $vouchers = $this->filteredQuery($request)->orderByDesc('voucher_date')->orderByDesc('id')->get();

        return view('vouchers.print_list', [
            'vouchers' => $vouchers,
            'receiptTotal' => (float) $vouchers->where('type', 'receipt')->sum('amount'),
            'paymentTotal' => (float) $vouchers->where('type', 'payment')->sum('amount'),
            'journalTotal' => (float) $vouchers->where('type', 'journal')->sum('amount'),
            'filters' => $request->only(['q', 'type', 'from', 'to']),
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = Voucher::with(['customer', 'jobOrder', 'account']);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('voucher_no', 'like', "%{$q}%")
                    ->orWhere('party', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('reference', 'like', "%{$q}%");
            });
        }
        if ($request->filled('from')) {
            $query->whereDate('voucher_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('voucher_date', '<=', $request->to);
        }

        return $query;
    }

    public function create(Request $request)
    {
        $type = in_array($request->query('type'), ['payment', 'journal'], true) ? $request->query('type') : 'receipt';
        $voucher = new Voucher([
            'type' => $type,
            'voucher_date' => now()->toDateString(),
            'payment_method' => 'Cash',
            'job_order_id' => $request->query('job_order_id'),
            'account_id' => $request->query('account_id'),
            'investor_id' => $request->query('investor_id'),
            'customer_id' => $request->query('customer_id'),
            'amount' => $request->query('amount'),
            'party' => $request->query('party', ''),
            'description' => $request->query('description', ''),
        ]);

        return view('vouchers.form', $this->formData($voucher));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $prefix = match ($data['type']) {
            'payment' => 'PV',
            'journal' => 'JV',
            default => 'RV',
        };
        $lastNo = Voucher::where('type', $data['type'])->pluck('voucher_no')
            ->map(fn ($no) => (int) preg_replace('/\D+/', '', (string) $no))->max() ?? 0;
        $data['voucher_no'] = $prefix . '-' . str_pad((string) ($lastNo + 1), 4, '0', STR_PAD_LEFT);
        $data['created_by'] = auth()->id();

        $voucher = Voucher::create($data);
        log_activity('voucher', "{$voucher->typeLabel($voucher->type)} {$voucher->voucher_no} of " . pkr($voucher->amount) . " ({$voucher->party}) created");

        return redirect()->route('vouchers.index', ['type' => $voucher->type])
            ->with('success', "{$voucher->typeLabel($voucher->type)} {$voucher->voucher_no} save ho gaya.");
    }

    public function edit(Voucher $voucher)
    {
        return view('vouchers.form', $this->formData($voucher));
    }

    public function update(Request $request, Voucher $voucher)
    {
        $voucher->update($this->validated($request));
        log_activity('voucher', "Voucher {$voucher->voucher_no} updated");

        return redirect()->route('vouchers.index', ['type' => $voucher->type])
            ->with('success', "Voucher {$voucher->voucher_no} update ho gaya.");
    }

    public function destroy(Voucher $voucher)
    {
        $no = $voucher->voucher_no;
        $type = $voucher->type;
        $voucher->delete();
        log_activity('voucher', "Voucher {$no} deleted");

        return redirect()->route('vouchers.index', ['type' => $type])->with('success', "Voucher {$no} delete ho gaya.");
    }

    public function print(Voucher $voucher)
    {
        $voucher->load(['customer', 'jobOrder.customer', 'creator']);

        return view('vouchers.print', ['voucher' => $voucher]);
    }

    private function formData(Voucher $voucher): array
    {
        return [
            'voucher' => $voucher,
            'customers' => Customer::orderBy('name')->get(),
            'orders' => JobOrder::with('customer')->orderByDesc('id')->get(),
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
            'investors' => Investor::orderBy('name')->get(),
            'methods' => ['Cash', 'Bank Transfer', 'Cheque', 'Online'],
            'types' => Voucher::types(),
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:receipt,payment,journal'],
            'voucher_date' => ['required', 'date'],
            'party' => ['required', 'string', 'max:255'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'investor_id' => ['nullable', 'exists:investors,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
