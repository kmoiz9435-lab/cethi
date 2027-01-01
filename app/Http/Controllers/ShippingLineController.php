<?php

namespace App\Http\Controllers;

use App\Models\ShippingLine;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShippingLineController extends Controller
{
    public function index(Request $request)
    {
        $query = ShippingLine::query()
            ->withCount('deposits')
            ->withSum('deposits as deposited', 'deposit_amount')
            ->withSum('deposits as refunded', 'refund_amount')
            ->withSum(['deposits as pending_amount' => fn ($q) => $q->where('status', 'pending')], 'deposit_amount')
            ->withSum(['deposits as partial_deposit' => fn ($q) => $q->where('status', 'partial')], 'deposit_amount')
            ->withSum(['deposits as partial_refund' => fn ($q) => $q->where('status', 'partial')], 'refund_amount');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where('name', 'like', "%{$q}%");
        }

        $lines = $query->orderBy('name')->paginate(10)->withQueryString();
        return view('shipping_lines.index', compact('lines'));
    }

    public function create()
    {
        return view('shipping_lines.form', ['line' => new ShippingLine()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $line = ShippingLine::create($data);
        log_activity('shipping_line', "Shipping line {$line->name} added");

        return redirect()->route('shipping-lines.index')->with('success', 'Shipping line add ho gayi.');
    }

    public function edit(ShippingLine $shippingLine)
    {
        $shippingLine->load([
            'deposits' => fn ($q) => $q->with('jobOrder')->orderByDesc('deposit_date')->orderByDesc('id'),
        ]);

        return view('shipping_lines.form', ['line' => $shippingLine]);
    }

    public function update(Request $request, ShippingLine $shippingLine)
    {
        $lineData = $this->validated($request, $shippingLine->id);

        $depInput = $request->validate([
            'deposits' => ['nullable', 'array'],
            'deposits.*.container_no' => ['nullable', 'string', 'max:100'],
            'deposits.*.container_size' => ['nullable', 'string', 'max:50'],
            'deposits.*.deposit_date' => ['nullable', 'date'],
            'deposits.*.deposit_amount' => ['required', 'numeric', 'min:0'],
            'deposits.*.refund_amount' => ['nullable', 'numeric', 'min:0'],
            'deposits.*.refund_date' => ['nullable', 'date'],
            'deposits.*.status' => ['required', Rule::in(['pending', 'partial', 'refunded', 'deducted'])],
            'deposits.*.remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $shippingLine->update($lineData);

        foreach ($depInput['deposits'] ?? [] as $depId => $row) {
            $deposit = $shippingLine->deposits()->whereKey($depId)->first();
            if (! $deposit) {
                continue;
            }
            $deposit->update([
                'container_no' => $row['container_no'] ?? null,
                'container_size' => $row['container_size'] ?? $deposit->container_size,
                'deposit_date' => !empty($row['deposit_date']) ? $row['deposit_date'] : $deposit->deposit_date,
                'deposit_amount' => round((float) $row['deposit_amount'], 2),
                'refund_amount' => round((float) ($row['refund_amount'] ?? 0), 2),
                'refund_date' => !empty($row['refund_date']) ? $row['refund_date'] : null,
                'status' => $row['status'],
                'remarks' => $row['remarks'] ?? null,
            ]);
        }

        log_activity('shipping_line', "Shipping line {$shippingLine->name} updated");

        return redirect()->route('shipping-lines.index')->with('success', 'Shipping line aur uske deposits update ho gaye.');
    }

    public function destroy(ShippingLine $shippingLine)
    {
        if ($shippingLine->deposits()->exists()) {
            return back()->with('error', 'Is shipping line ke deposits mojood hain, delete nahi ho sakti.');
        }
        $name = $shippingLine->name;
        $shippingLine->delete();
        log_activity('shipping_line', "Shipping line {$name} deleted");

        return redirect()->route('shipping-lines.index')->with('success', "Shipping line {$name} delete ho gayi.");
    }

    public function print(ShippingLine $shippingLine)
    {
        $shippingLine->load(['deposits.jobOrder.customer']);
        $deposited = (float) $shippingLine->deposits->sum('deposit_amount');
        $refunded = (float) $shippingLine->deposits->sum('refund_amount');
        $outstanding = (float) $shippingLine->deposits->sum(fn ($d) => $d->outstanding());

        return view('shipping_lines.print', compact('shippingLine', 'deposited', 'refunded', 'outstanding'));
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('shipping_lines', 'name')->ignore($ignoreId)],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'opening_balance' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['opening_balance'] = $data['opening_balance'] ?? 0;

        return $data;
    }
}
