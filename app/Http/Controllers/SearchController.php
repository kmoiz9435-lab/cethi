<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Investor;
use App\Models\JobOrder;
use App\Models\PortEntry;
use App\Models\SecurityDeposit;
use App\Models\Staff;
use App\Models\Transport;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $results = [];

        if (strlen($q) >= 2) {
            $like = "%{$q}%";

            $results['Job Orders'] = JobOrder::with('customer')
                ->where(fn ($w) => $w->where('order_no', 'like', $like)->orWhere('description', 'like', $like)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like)))
                ->limit(5)->get()
                ->map(fn ($o) => ['title' => "{$o->order_no} – {$o->customer->name}", 'sub' => $o->description, 'url' => route('job-orders.show', $o)]);

            $results['Customers'] = Customer::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('company', 'like', $like)->orWhere('phone', 'like', $like))
                ->limit(5)->get()
                ->map(fn ($c) => ['title' => $c->name, 'sub' => trim(($c->company ?? '') . ' ' . ($c->phone ?? '')), 'url' => route('customers.show', $c)]);

            $results['Security Deposits'] = SecurityDeposit::with('shippingLine')
                ->where(fn ($w) => $w->where('deposit_no', 'like', $like)->orWhere('container_no', 'like', $like)
                    ->orWhereHas('shippingLine', fn ($l) => $l->where('name', 'like', $like)))
                ->limit(5)->get()
                ->map(fn ($d) => ['title' => "{$d->deposit_no} – Container {$d->container_no}", 'sub' => ($d->shippingLine->name ?? '') . ' · ' . status_label($d->status), 'url' => route('deposits.show', $d)]);

            $results['Transport'] = Transport::with('vehicle')
                ->where(fn ($w) => $w->where('trip_no', 'like', $like)->orWhere('driver_name', 'like', $like)
                    ->orWhere('from_location', 'like', $like)->orWhere('to_location', 'like', $like))
                ->limit(5)->get()
                ->map(fn ($t) => ['title' => "{$t->trip_no} – " . ($t->from_location ?: '?') . ' → ' . ($t->to_location ?: '?'), 'sub' => ($t->vehicle->vehicle_no ?? '') . ' · ' . status_label($t->status), 'url' => route('transport.index', ['q' => $t->trip_no])]);

            $results['Port Entries'] = PortEntry::where(fn ($w) => $w->where('entry_no', 'like', $like)->orWhere('container_no', 'like', $like))
                ->limit(5)->get()
                ->map(fn ($p) => ['title' => "{$p->entry_no} – " . ($p->container_no ?: status_label($p->entry_type)), 'sub' => fmt_date($p->entry_date), 'url' => route('port.index', ['q' => $p->entry_no])]);

            $results['Expenses'] = Expense::where(fn ($w) => $w->where('expense_no', 'like', $like)->orWhere('description', 'like', $like)->orWhere('category', 'like', $like))
                ->limit(5)->get()
                ->map(fn ($e) => ['title' => "{$e->expense_no} – {$e->category}", 'sub' => pkr($e->amount) . ' · ' . fmt_date($e->expense_date), 'url' => route('expenses.index', ['q' => $e->expense_no])]);

            $results['Staff'] = Staff::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('emp_no', 'like', $like)->orWhere('phone', 'like', $like))
                ->limit(5)->get()
                ->map(fn ($s) => ['title' => $s->name, 'sub' => "{$s->emp_no} · " . ($s->designation ?? ''), 'url' => route('staff.show', $s)]);

            $results['Investors'] = Investor::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like))
                ->limit(5)->get()
                ->map(fn ($i) => ['title' => $i->name, 'sub' => $i->phone ?? '', 'url' => route('investors.show', $i)]);

            $results = array_filter($results, fn ($items) => $items->isNotEmpty());
        }

        return view('search.index', ['q' => $q, 'results' => $results]);
    }
}
