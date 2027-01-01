<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Investor;
use App\Models\InvestorTransaction;
use App\Models\JobOrder;
use App\Models\PortEntry;
use App\Models\SecurityDeposit;
use App\Models\ShippingLine;
use App\Models\Transport;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class JobOrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $this->filteredQuery($request)->orderByDesc('order_date')->orderByDesc('id')->paginate(10)->withQueryString();
        $counts = JobOrder::statusCounts();
        $total = JobOrder::count();

        return view('job_orders.index', compact('orders', 'counts', 'total'));
    }

    public function printList(Request $request)
    {
        $orders = $this->filteredQuery($request)->orderByDesc('order_date')->orderByDesc('id')->get();

        return view('job_orders.print_list', [
            'orders' => $orders,
            'totalAmount' => (float) $orders->sum('total_amount'),
            'filters' => $request->only(['q', 'status', 'from', 'to']),
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = JobOrder::with(['customer', 'deposits', 'transports.vehicle', 'portEntries']);

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($w) use ($q) {
                $w->where('order_no', 'like', "%{$q}%")
                    ->orWhere('bl_no', 'like', "%{$q}%")
                    ->orWhere('container_no', 'like', "%{$q}%")
                    ->orWhere('vessel_name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('commodity', 'like', "%{$q}%")
                    ->orWhere('marka', 'like', "%{$q}%")
                    ->orWhere('border_agent', 'like', "%{$q}%")
                    ->orWhere('gd_no', 'like', "%{$q}%")
                    ->orWhere('no_of_packages', 'like', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('company', 'like', "%{$q}%"))
                    ->orWhereHas('deposits', fn ($d) => $d->where('container_no', 'like', "%{$q}%"))
                    ->orWhereHas('portEntries', fn ($p) => $p->where('container_no', 'like', "%{$q}%"))
                    ->orWhereHas('transports', fn ($t) => $t->where('driver_name', 'like', "%{$q}%")
                        ->orWhere('driver_phone', 'like', "%{$q}%")
                        ->orWhere('transport_name', 'like', "%{$q}%")
                        ->orWhere('notes', 'like', "%{$q}%")
                        ->orWhereHas('vehicle', fn ($v) => $v->where('vehicle_no', 'like', "%{$q}%")));
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from')) {
            $query->whereDate('order_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('order_date', '<=', $request->to);
        }

        return $query;
    }

    public function create(Request $request)
    {
        $customers = Customer::orderBy('name')->get();
        return view('job_orders.form', [
            'order' => new JobOrder(['order_date' => now()->toDateString(), 'size' => '20ft', 'qty' => 1, 'status' => 'pending']),
            'customers' => $customers,
            'sizes' => ['20ft', '40ft', '40HC', 'Other'],
            'statuses' => ['pending', 'in_progress', 'completed', 'cancelled'],
            'selectedCustomer' => $request->query('customer_id'),
            'vehicles' => Vehicle::orderBy('vehicle_no')->get(),
            'shippingLines' => ShippingLine::orderBy('name')->get(),
            'investors' => Investor::orderBy('name')->get(),
            'transporters' => Transport::whereNotNull('transport_name')->orderBy('transport_name')->get(),
        ] + $this->formDefaults());
    }

    private function formDefaults(): array
    {
        $customerDefaults = JobOrder::query()
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get(['customer_id', 'consignee_name', 'consignee_phone', 'border_agent'])
            ->groupBy('customer_id')
            ->map(function ($orders) {
                foreach ($orders as $o) {
                    if ($o->consignee_name || $o->consignee_phone || $o->border_agent) {
                        return [
                            'consignee_name' => $o->consignee_name ?: '',
                            'consignee_phone' => $o->consignee_phone ?: '',
                            'border_agent' => $o->border_agent ?: '',
                        ];
                    }
                }
                return ['consignee_name' => '', 'consignee_phone' => '', 'border_agent' => ''];
            });

        $borderAgents = JobOrder::query()
            ->whereNotNull('border_agent')
            ->where('border_agent', '!=', '')
            ->distinct()
            ->orderBy('border_agent')
            ->pluck('border_agent');

        $insuranceCompanies = collect(['Shaheen Insurance Pvt Ltd', 'Crescent Star Insurance']);
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('insurance_companies')) {
                $insuranceCompanies = $insuranceCompanies->merge(
                    \App\Models\InsuranceCompany::orderBy('name')->pluck('name')
                );
            }
        } catch (\Throwable $e) {
        }
        $insuranceCompanies = $insuranceCompanies
            ->merge(
                JobOrder::query()
                    ->whereNotNull('insurance_company')
                    ->where('insurance_company', '!=', '')
                    ->distinct()
                    ->pluck('insurance_company')
            )
            ->unique()
            ->values();

        return [
            'customerDefaults' => $customerDefaults,
            'borderAgents' => $borderAgents,
            'insuranceCompanies' => $insuranceCompanies,
        ];
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['order_no'] = next_number(JobOrder::class, 'order_no', 'JO');
        $data['size'] = $data['size'] ?? 'N/A';
        $data['qty'] = $data['qty'] ?? 1;
        $data['rate'] = $data['rate'] ?? 0;
        $data['total_amount'] = round($data['qty'] * $data['rate'], 2);
        $data['custom_expense'] = $data['custom_expense'] ?? 0;
        $data['assessable_value'] = $data['assessable_value'] ?? 0;
        if (! empty($data['delivery_date'])) {
            $data['status'] = 'completed';
        }
        $data['duty'] = $data['duty'] ?? 0;
        $data['insurance_commission_percent'] = $data['insurance_commission_percent'] ?? 0;
        $data['insurance_commission_amount'] = round(((float) ($data['duty'] ?? 0)) * ((float) $data['insurance_commission_percent']) / 100, 2);
        $ceSum = (float) ($data['custom_expense_ao'] ?? 0) + (float) ($data['custom_expense_pa'] ?? 0) + (float) ($data['custom_expense_dc'] ?? 0) + (float) ($data['custom_expense_other'] ?? 0);
        if ($ceSum > 0) {
            $data['custom_expense'] = $ceSum;
        }
        $data['insurance'] = $data['insurance'] ?? 0;
        $data['duty'] = $data['duty'] ?? 0;
        $data['order_date'] = $data['order_date'] ?? now()->toDateString();
        $data['created_by'] = auth()->id();

        $order = JobOrder::create($data);
        $this->saveStages($request, $order);
        log_activity('job_order', "Job Order {$order->order_no} created for {$order->customer->name}");

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'id' => $order->id, 'order_no' => $order->order_no]);
        }

        return redirect()->route('job-orders.show', $order)->with('success', "Job Order {$order->order_no} ban gaya.");
    }

    public function show(JobOrder $jobOrder)
    {
        $jobOrder->load(['customer', 'deposits.shippingLine', 'transports.vehicle', 'portEntries.shippingLine', 'expenses', 'payments', 'vouchers']);
        return view('job_orders.show', ['order' => $jobOrder]);
    }

    public function edit(JobOrder $jobOrder)
    {
        return view('job_orders.form', [
            'order' => $jobOrder,
            'customers' => Customer::orderBy('name')->get(),
            'sizes' => ['20ft', '40ft', '40HC', 'Other'],
            'statuses' => ['pending', 'in_progress', 'completed', 'cancelled'],
            'selectedCustomer' => $jobOrder->customer_id,
            'vehicles' => Vehicle::orderBy('vehicle_no')->get(),
            'shippingLines' => ShippingLine::orderBy('name')->get(),
            'investors' => Investor::orderBy('name')->get(),
            'transporters' => Transport::whereNotNull('transport_name')->orderBy('transport_name')->get(),
        ] + $this->formDefaults());
    }

    public function update(Request $request, JobOrder $jobOrder)
    {
        $data = $this->validated($request);
        $data['size'] = $data['size'] ?? ($jobOrder->size ?: 'N/A');
        $data['qty'] = $data['qty'] ?? ($jobOrder->qty ?: 1);
        $data['rate'] = $data['rate'] ?? ($jobOrder->rate ?: 0);
        $data['total_amount'] = round($data['qty'] * $data['rate'], 2);
        $data['custom_expense'] = $data['custom_expense'] ?? 0;
        $data['assessable_value'] = $data['assessable_value'] ?? 0;
        if (! empty($data['delivery_date'])) {
            $data['status'] = 'completed';
        }
        $data['duty'] = $data['duty'] ?? 0;
        $data['insurance_commission_percent'] = $data['insurance_commission_percent'] ?? 0;
        $data['insurance_commission_amount'] = round(((float) ($data['duty'] ?? 0)) * ((float) $data['insurance_commission_percent']) / 100, 2);
        $ceSum = (float) ($data['custom_expense_ao'] ?? 0) + (float) ($data['custom_expense_pa'] ?? 0) + (float) ($data['custom_expense_dc'] ?? 0) + (float) ($data['custom_expense_other'] ?? 0);
        if ($ceSum > 0) {
            $data['custom_expense'] = $ceSum;
        }
        $data['insurance'] = $data['insurance'] ?? 0;
        $data['duty'] = $data['duty'] ?? 0;
        // Never accidentally wipe existing container_no when updating RO/status/other stages
        $incomingContainer = trim((string) ($data['container_no'] ?? ''));
        if ($incomingContainer === '' || strtoupper($incomingContainer) === 'N/A') {
            $shipContainer = trim((string) $request->input('shipline_container_no', ''));
            $tvContainers = collect($request->input('transport_vehicles', []))
                ->pluck('container_no')
                ->map(fn ($c) => trim((string) $c))
                ->filter(fn ($c) => $c !== '' && strtoupper($c) !== 'N/A')
                ->values()
                ->implode(', ');

            if ($shipContainer !== '' && strtoupper($shipContainer) !== 'N/A') {
                $data['container_no'] = $shipContainer;
            } elseif ($tvContainers !== '') {
                $data['container_no'] = $tvContainers;
            } elseif (! empty($jobOrder->container_no) && strtoupper(trim((string) $jobOrder->container_no)) !== 'N/A') {
                unset($data['container_no']);
            }
        }

        $jobOrder->update($data);
        $this->saveStages($request, $jobOrder);
        log_activity('job_order', "Job Order {$jobOrder->order_no} updated");

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'id' => $jobOrder->id, 'order_no' => $jobOrder->order_no]);
        }

        if ($request->filled('next_stage')) {
            return redirect()->route('job-orders.edit', [$jobOrder, 'stage' => (int) $request->input('next_stage')])->with('success', 'Job Order save ho gaya.');
        }

        return redirect()->route('job-orders.show', $jobOrder)->with('success', 'Job Order update ho gaya.');
    }

    public function updateStatus(Request $request, JobOrder $jobOrder)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed,cancelled'],
        ]);
        $jobOrder->update(['status' => $data['status']]);
        log_activity('job_order', "Job Order {$jobOrder->order_no} marked as " . status_label($data['status']));

        return back()->with('success', 'Status update ho gaya.');
    }

    public function destroy(JobOrder $jobOrder)
    {
        $no = $jobOrder->order_no;
        $jobOrder->delete();
        log_activity('job_order', "Job Order {$no} deleted");

        return redirect()->route('job-orders.index')->with('success', "Job Order {$no} delete ho gaya.");
    }

    public function print(JobOrder $jobOrder)
    {
        $jobOrder->load(['customer', 'deposits.shippingLine', 'deposits.investor', 'transports.vehicle', 'portEntries.shippingLine', 'expenses']);
        return view('job_orders.print', ['order' => $jobOrder]);
    }

    public function bill(JobOrder $jobOrder)
    {
        $jobOrder->load(['customer', 'deposits.shippingLine', 'transports', 'portEntries', 'expenses']);
        return view('job_orders.bill', ['order' => $jobOrder]);
    }

    public function liftingLetter(JobOrder $jobOrder)
    {
        $jobOrder->load(['customer', 'deposits.shippingLine', 'transports.vehicle', 'portEntries']);
        return view('job_orders.lifting_letter', ['order' => $jobOrder]);
    }

    public function saveLiftingLetter(Request $request, JobOrder $jobOrder)
    {
        $request->validate([
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx'],
        ]);

        $existing = is_array($jobOrder->lifting_letter_data) ? $jobOrder->lifting_letter_data : [];
        $attachments = is_array($existing['attachments'] ?? null) ? $existing['attachments'] : [];

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }
                $path = $file->store('lifting-letters/' . $jobOrder->id, 'public');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                ];
            }
        }

        $letter = $request->input('letter', []);
        $letter['attachments'] = array_values($attachments);
        $jobOrder->update(['lifting_letter_data' => $letter]);
        log_activity('job_order', "Vehicle lifting letter updated for {$jobOrder->order_no}");

        return redirect()->route('job-orders.lifting-letter', $jobOrder)->with('success', 'Vehicle Lifting Letter aur documents save ho gaye.');
    }

    public function viewLiftingAttachment(JobOrder $jobOrder, int $index)
    {
        $data = is_array($jobOrder->lifting_letter_data) ? $jobOrder->lifting_letter_data : [];
        $attachments = is_array($data['attachments'] ?? null) ? $data['attachments'] : [];
        $att = $attachments[$index] ?? null;
        abort_if(! $att || empty($att['path']) || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($att['path']), 404);

        return \Illuminate\Support\Facades\Storage::disk('public')->response($att['path'], $att['name'] ?? null);
    }

    public function deleteLiftingAttachment(Request $request, JobOrder $jobOrder)
    {
        $index = (int) $request->input('index', -1);
        $data = is_array($jobOrder->lifting_letter_data) ? $jobOrder->lifting_letter_data : [];
        $attachments = is_array($data['attachments'] ?? null) ? $data['attachments'] : [];

        if (isset($attachments[$index])) {
            $path = $attachments[$index]['path'] ?? null;
            if ($path && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            }
            array_splice($attachments, $index, 1);
            $data['attachments'] = array_values($attachments);
            $jobOrder->update(['lifting_letter_data' => $data]);
        }

        return redirect()->route('job-orders.lifting-letter', $jobOrder)->with('success', 'Attachment delete ho gayi.');
    }

    public function saveBill(Request $request, JobOrder $jobOrder)
    {
        $bill = $request->input('bill', []);

        $receiptCustom = collect($bill['receipt_custom'] ?? [])
            ->map(fn ($r) => [
                'label' => trim((string) ($r['label'] ?? '')),
                'amount' => (float) ($r['amount'] ?? 0),
            ])
            ->filter(fn ($r) => $r['label'] !== '' || $r['amount'] > 0)
            ->values()
            ->all();

        $withoutCustom = collect($bill['without_custom'] ?? [])
            ->map(fn ($r) => [
                'label' => trim((string) ($r['label'] ?? '')),
                'amount' => (float) ($r['amount'] ?? 0),
            ])
            ->filter(fn ($r) => $r['label'] !== '' || $r['amount'] > 0)
            ->values()
            ->all();

        $bill['receipt_custom'] = $receiptCustom;
        $bill['without_custom'] = $withoutCustom;

        $receiptTotal = collect($bill['receipt'] ?? [])->sum(fn ($v) => (float) $v)
            + collect($receiptCustom)->sum('amount');
        $withoutTotal = collect($bill['without_receipt'] ?? [])->sum(fn ($v) => (float) $v)
            + collect($withoutCustom)->sum('amount');
        $grandTotal = round($receiptTotal + $withoutTotal, 2);

        $bill['grand_total'] = $grandTotal;
        $jobOrder->update([
            'bill_data' => $bill,
            'total_amount' => $grandTotal,
        ]);

        // Clean up any legacy Bill Sheet duplicate rows from expenses
        \App\Models\Expense::where('job_order_id', $jobOrder->id)
            ->where('payment_method', 'Bill Sheet')
            ->delete();

        log_activity('job_order', "Bill updated for {$jobOrder->order_no} (" . pkr($grandTotal) . ')');

        return redirect()->route('job-orders.bill', $jobOrder)->with('success', 'Bill save ho gaya.');
    }

    private function saveStages(Request $request, JobOrder $order): void
    {
        $tvRows = collect($request->input('transport_vehicles', []))
            ->filter(fn ($r) => !empty($r['vehicle_no']) || !empty($r['container_no']) || !empty($r['driver_name']) || !empty($r['driver_phone']))
            ->values();

        if ($tvRows->isNotEmpty()) {
            if (! $request->filled('container_no')) {
                $containers = $tvRows->pluck('container_no')->map(fn ($c) => trim((string) $c))->filter()->implode(', ');
                if ($containers !== '') {
                    $order->update(['container_no' => $containers]);
                }
            }
            $existingTransports = $order->transports()->orderBy('id')->get();
            foreach ($tvRows as $i => $row) {
                $vehicleId = $existingTransports[$i]->vehicle_id ?? null;
                $vNoRaw = trim((string) ($row['vehicle_no'] ?? ''));
                if ($vNoRaw !== '') {
                    $vNo = strtoupper($vNoRaw);
                    $vehicle = Vehicle::firstOrCreate(
                        ['vehicle_no' => $vNo],
                        ['type' => 'Truck', 'ownership' => 'rented', 'is_active' => true]
                    );
                    $vehicleId = $vehicle->id;
                }
                $rowContainer = trim((string) ($row['container_no'] ?? ''));
                $baseNote = trim((string) ($request->input('transport_notes') ?? ''));
                $rowNote = $rowContainer !== ''
                    ? trim('Container: ' . $rowContainer . ($baseNote !== '' ? ' | ' . $baseNote : ''))
                    : ($baseNote !== '' ? $baseNote : null);

                $isPending = !empty($row['is_pending']);
                $rowLoadingDate = $isPending ? '' : trim((string) ($row['loading_date'] ?? ''));
                $rowStatus = (!$isPending && $rowLoadingDate !== '' && ! \Illuminate\Support\Carbon::parse($rowLoadingDate)->isFuture()) ? 'gate_out' : 'pending';

                $fallbackDate = $existingTransports[$i]->trip_date ?? $order->order_date ?? now()->toDateString();

                $transportData = [
                    'transport_name' => $request->input('transport_name'),
                    'transport_phone' => $request->input('transport_phone'),
                    'transport_address' => $request->input('transport_address'),
                    'vehicle_id' => $vehicleId,
                    'driver_name' => !empty($row['driver_name']) ? $row['driver_name'] : 'TBD',
                    'driver_phone' => $row['driver_phone'] ?? null,
                    'from_location' => $request->input('transport_from') ?: 'Port',
                    'to_location' => $request->input('transport_to') ?: 'Destination',
                    'trip_date' => $rowLoadingDate !== '' ? $rowLoadingDate : $fallbackDate,
                    'fare_amount' => $i === 0 ? (float) ($request->input('transport_fare') ?: 0) : 0,
                    'diesel_amount' => $i === 0 ? (float) ($request->input('transport_diesel') ?: 0) : 0,
                    'other_expense' => $i === 0 ? (float) ($request->input('transport_other') ?: 0) : 0,
                    'status' => $rowStatus,
                    'notes' => $rowNote,
                ];
                if (isset($existingTransports[$i])) {
                    $existingTransports[$i]->update($transportData);
                } else {
                    Transport::create(array_merge($transportData, [
                        'trip_no' => next_number(Transport::class, 'trip_no', 'TR'),
                        'job_order_id' => $order->id,
                        'created_by' => auth()->id(),
                    ]));
                }
            }
            $allTrs = $order->transports()->get();
            if ($allTrs->isNotEmpty() && $allTrs->every(fn ($t) => $t->status === 'gate_out')) {
                $order->delivery_date = $allTrs->pluck('trip_date')->filter()->max();
                $order->save();
            } else {
                $order->delivery_date = null;
                $order->save();
            }
        } elseif ($request->filled('transport_name') || $request->filled('transport_vehicle_id') || $request->filled('transport_driver_name') || $request->filled('transport_from') || $request->filled('transport_to')) {
            $transportData = [
                'transport_name' => $request->input('transport_name'),
                'transport_phone' => $request->input('transport_phone'),
                'transport_address' => $request->input('transport_address'),
                'vehicle_id' => $request->input('transport_vehicle_id') ?: null,
                'driver_name' => $request->input('transport_driver_name') ?: 'TBD',
                'driver_phone' => $request->input('transport_driver_phone'),
                'from_location' => $request->input('transport_from') ?: 'Port',
                'to_location' => $request->input('transport_to') ?: 'Destination',
                'trip_date' => $request->input('transport_date') ?: $order->order_date,
                'fare_amount' => (float) ($request->input('transport_fare') ?: 0),
                'diesel_amount' => (float) ($request->input('transport_diesel') ?: 0),
                'other_expense' => (float) ($request->input('transport_other') ?: 0),
                'status' => $request->input('transport_gate_out_status', 'pending'),
                'notes' => $request->input('transport_notes'),
            ];
            $existingTransport = $order->transports()->first();
            if ($existingTransport) {
                $existingTransport->update($transportData);
            } else {
                Transport::create(array_merge($transportData, [
                    'trip_no' => next_number(Transport::class, 'trip_no', 'TR'),
                    'job_order_id' => $order->id,
                    'created_by' => auth()->id(),
                ]));
            }
        }

        if ($request->filled('port_container_no') || $request->filled('port_name') || (float) $request->input('port_charges') > 0) {
            $portData = [
                'entry_type' => $request->input('port_entry_type') ?: 'gate_in',
                'container_no' => $request->input('port_container_no') ?: 'N/A',
                'shipping_line_id' => $request->input('port_shipping_line_id') ?: null,
                'port_name' => $request->input('port_name') ?: 'KICT',
                'entry_date' => $request->input('port_date') ?: $order->order_date,
                'charges' => (float) ($request->input('port_charges') ?: 0),
                'description' => $request->input('port_description'),
            ];
            $existingPort = $order->portEntries()->first();
            if ($existingPort) {
                $existingPort->update($portData);
            } else {
                PortEntry::create(array_merge($portData, [
                    'entry_no' => next_number(PortEntry::class, 'entry_no', 'PE'),
                    'job_order_id' => $order->id,
                    'created_by' => auth()->id(),
                ]));
            }
        }

        if ($request->filled('shipline_shipping_line_id')) {
            $depAmt = (float) ($request->input('shipline_deposit_amount') ?: 0);
            $paidBy = $request->input('shipline_paid_by') ?: 'office';
            $invId = $paidBy === 'investor' ? ($request->input('shipline_investor_id') ?: null) : null;
            $pct = $paidBy === 'investor' ? (float) ($request->input('shipline_investor_commission_pct') ?: 0) : 0;
            $commAmt = $paidBy === 'investor' ? round($depAmt * $pct / 100, 2) : 0;
            $depDate = $request->input('shipline_deposit_date') ?: $order->order_date;

            $existing = $order->deposits()->first();
            $shipContainerRaw = trim((string) $request->input('shipline_container_no', ''));
            $depositContainer = ($shipContainerRaw !== '' && strtoupper($shipContainerRaw) !== 'N/A')
                ? $shipContainerRaw
                : (($order->container_no && strtoupper(trim((string) $order->container_no)) !== 'N/A') ? $order->container_no : 'N/A');

            $depositPayload = [
                'shipping_line_id' => $request->input('shipline_shipping_line_id') ?: null,
                'job_order_id' => $order->id,
                'container_no' => $depositContainer,
                'container_size' => $order->size,
                'deposit_amount' => $depAmt,
                'deposit_date' => $depDate,
                'paid_by' => $paidBy,
                'investor_id' => $invId,
                'investor_commission_pct' => $pct,
                'investor_commission_amount' => $commAmt,
                'remarks' => $request->input('shipline_remarks'),
            ];

            if ($existing) {
                $existing->update($depositPayload);
                $deposit = $existing;
            } else {
                $deposit = SecurityDeposit::create($depositPayload + [
                    'deposit_no' => next_number(SecurityDeposit::class, 'deposit_no', 'SD'),
                    'status' => 'held',
                    'created_by' => auth()->id(),
                ]);
            }

            if ($paidBy === 'investor' && $invId) {
                $txnNote = "Security Deposit {$deposit->deposit_no} (Commission: {$pct}% / " . pkr($commAmt) . ')';
                $existingTxn = InvestorTransaction::where('type', 'investment')
                    ->where('notes', 'like', "Security Deposit {$deposit->deposit_no}%")
                    ->first();

                if ($existingTxn) {
                    $existingTxn->update([
                        'investor_id' => $invId,
                        'amount' => $depAmt,
                        'txn_date' => $depDate,
                        'notes' => $txnNote,
                    ]);
                } else {
                    InvestorTransaction::create([
                        'investor_id' => $invId,
                        'type' => 'investment',
                        'amount' => $depAmt,
                        'txn_date' => $depDate,
                        'notes' => $txnNote,
                        'created_by' => auth()->id(),
                    ]);
                }
            }
        }
    }

    private function validated(Request $request): array
    {
        $numericFields = [
            'assessable_value', 'duty', 'insurance', 'insurance_commission_percent',
            'do_payment_amount', 'custom_expense', 'custom_expense_ao',
            'custom_expense_pa', 'custom_expense_dc', 'custom_expense_other', 'rate',
        ];
        $cleaned = [];
        foreach ($numericFields as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $cleaned[$field] = str_replace(',', '', trim($request->input($field)));
            }
        }
        if ($cleaned) {
            $request->merge($cleaned);
        }

        return $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'consignee_name' => ['nullable', 'string', 'max:150'],
            'consignee_phone' => ['nullable', 'string', 'max:50'],
            'border_agent' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'bl_no' => ['nullable', 'string', 'max:100'],
            'igm_no' => ['nullable', 'string', 'max:100'],
            'index_no' => ['nullable', 'string', 'max:100'],
            'container_no' => ['nullable', 'string', 'max:100'],
            'no_of_packages' => ['nullable', 'string', 'max:150'],
            'document_received_date' => ['nullable', 'date'],
            'vessel_name' => ['nullable', 'string', 'max:150'],
            'vessel_eta' => ['nullable', 'date'],
            'release_order_status' => ['nullable', 'in:pending,cleared,hold'],
            'release_order_date' => ['nullable', 'date'],
            'do_status' => ['nullable', 'in:pending,received'],
            'do_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'do_payment_date' => ['nullable', 'date'],
            'gd_no' => ['nullable', 'string', 'max:100'],
            'gd_date' => ['nullable', 'date'],
            'gd_status' => ['nullable', 'in:pending,filed,examination,scanning,cleared,hold'],
            'gd_remarks' => ['nullable', 'string', 'max:1000'],
            'commodity' => ['nullable', 'string', 'max:255'],
            'assessable_value' => ['nullable', 'numeric', 'min:0'],
            'insurance' => ['nullable', 'numeric', 'min:0'],
            'insurance_commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'free_days' => ['nullable', 'integer', 'min:0'],
            'gd_weight' => ['nullable', 'string', 'max:50'],
            'marka' => ['nullable', 'string', 'max:150'],
            'duty' => ['nullable', 'numeric', 'min:0'],
            'insurance_company' => ['nullable', 'string', 'max:150'],
            'size' => ['nullable', 'string', 'max:20'],
            'qty' => ['nullable', 'integer', 'min:1'],
            'rate' => ['nullable', 'numeric', 'min:0'],
            'custom_expense' => ['nullable', 'numeric', 'min:0'],
            'custom_expense_ao' => ['nullable', 'numeric', 'min:0'],
            'custom_expense_pa' => ['nullable', 'numeric', 'min:0'],
            'custom_expense_dc' => ['nullable', 'numeric', 'min:0'],
            'custom_expense_other' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:pending,in_progress,completed,cancelled'],
            'order_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
