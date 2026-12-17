@extends('layouts.app')

@section('title', $order->exists ? 'Edit Job Order' : 'New Job Order')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $order->exists ? 'Edit Job Order ' . $order->order_no : 'New Job Order' }}</h2>
            <p>{{ $order->exists ? 'Job order ki details update karein.' : 'Naya job order banayein: customer, description, size aur qty.' }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ $order->exists ? route('job-orders.show', $order) : route('job-orders.index') }}" class="btn btn-outline">Back</a>
        </div>
    </div>

    @if($customers->isEmpty())
        <div class="alert alert-info">
            <span>Pehle koi customer add karein, phir job order banega.</span>
            <a href="{{ route('customers.create') }}" class="btn btn-dark btn-sm">Add Customer</a>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ $order->exists ? route('job-orders.update', $order) : route('job-orders.store') }}">
                @csrf
                @if($order->exists) @method('PUT') @endif

                <div class="form-grid">
                    <div class="field">
                        <label for="customer_id">Customer <span class="req">*</span></label>
                        <select id="customer_id" name="customer_id" required class="@error('customer_id') is-invalid @enderror">
                            <option value="">-- Select Customer --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $order->customer_id ?? $selectedCustomer) == $c->id)>
                                    {{ $c->name }}@if($c->company) ({{ $c->company }})@endif
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="status">Status <span class="req">*</span></label>
                        <select id="status" name="status" required>
                            @foreach($statuses as $st)
                                <option value="{{ $st }}" @selected(old('status', $order->status) === $st)>{{ status_label($st) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field col-2">
                        <label for="description">Description <span class="req">*</span></label>
                        <textarea id="description" name="description" required placeholder="Maal ki tafseel, e.g. Steel Fabrication, Container Loading...">{{ old('description', $order->description) }}</textarea>
                        @error('description') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="size">Size <span class="req">*</span></label>
                        <select id="size" name="size" required>
                            @foreach($sizes as $sz)
                                <option value="{{ $sz }}" @selected(old('size', $order->size) === $sz)>{{ $sz }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="qty">Quantity (containers) <span class="req">*</span></label>
                        <input type="number" id="qty" name="qty" min="1" value="{{ old('qty', $order->qty ?? 1) }}" required>
                        @error('qty') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="rate">Rate per container (PKR) <span class="req">*</span></label>
                        <input type="number" id="rate" name="rate" min="0" step="0.01" value="{{ old('rate', $order->rate ?? 0) }}" required>
                        @error('rate') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label>Total Amount (auto)</label>
                        <div style="padding:9px 12px; background:#f7f9fd; border:1px solid #d9e0ec; border-radius:10px; font-weight:800" id="total_preview">PKR 0</div>
                    </div>

                    <div class="field">
                        <label for="order_date">Order Date <span class="req">*</span></label>
                        <input type="date" id="order_date" name="order_date" value="{{ old('order_date', $order->order_date ? \Illuminate\Support\Carbon::parse($order->order_date)->toDateString() : now()->toDateString()) }}" required>
                        @error('order_date') <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label for="delivery_date">Delivery Date (optional)</label>
                        <input type="date" id="delivery_date" name="delivery_date" value="{{ old('delivery_date', $order->delivery_date ? \Illuminate\Support\Carbon::parse($order->delivery_date)->toDateString() : '') }}">
                    </div>

                    <div class="field col-2">
                        <label for="notes">Notes (optional)</label>
                        <textarea id="notes" name="notes" placeholder="Koi khaas hidayat...">{{ old('notes', $order->notes) }}</textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="{{ $order->exists ? route('job-orders.show', $order) : route('job-orders.index') }}" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $order->exists ? 'Update Job Order' : 'Save Job Order' }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
