<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\JobOrder;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index(Request $request)
    {
        $query = Voucher::with(['customer', 'jobOrder']);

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

        $filteredTotal = (float) (clone $query)->sum('amount');
        $vouchers = $query->orderByDesc('voucher_date')->orderByDesc('id')->paginate(10)->withQueryString();

        $receiptTotal = (float) Voucher::where('type', 'receipt')->sum('amount');
        $paymentTotal = (float) Voucher::where('type', 'payment')->sum('amount');
        $receiptCount = Voucher::where('type', 'receipt')->count();
        $paymentCount = Voucher::where('type', 'payment')->count();

        return view('vouchers.index', compact(
            'vouchers', 'filteredTotal', 'receiptTotal', 'paymentTotal', 'receiptCount', 'paymentCount'
        ));
    }

    public function create(Request $request)
    {
        $type = $request->query('type') === 'payment' ? 'payment' : 'receipt';
        $voucher = new Voucher([
            'type' => $type,
            'voucher_date' => now()->toDateString(),
            'payment_method' => 'Cash',
            'job_order_id' => $request->query('job_order_id'),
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
        $prefix = $data['type'] === 'payment' ? 'PV' : 'RV';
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
            'methods' => ['Cash', 'Bank Transfer', 'Cheque', 'Online'],
            'types' => Voucher::types(),
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:receipt,payment'],
            'voucher_date' => ['required', 'date'],
            'party' => ['required', 'string', 'max:255'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'job_order_id' => ['nullable', 'exists:job_orders,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
