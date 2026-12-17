<?php

use App\Models\Activity;
use Illuminate\Support\Facades\Auth;

if (! function_exists('pkr')) {
    function pkr($amount, int $decimals = 0): string
    {
        return 'PKR ' . number_format((float) $amount, $decimals);
    }
}

if (! function_exists('fmt_date')) {
    function fmt_date($date, string $format = 'd M Y'): string
    {
        if (empty($date)) {
            return '-';
        }
        try {
            return \Illuminate\Support\Carbon::parse($date)->format($format);
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }
}

if (! function_exists('status_label')) {
    function status_label(string $status): string
    {
        return match ($status) {
            'pending' => 'Pending',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'refunded' => 'Refunded',
            'partial' => 'Partial',
            'deducted' => 'Deducted',
            'planned' => 'Planned',
            'in_transit' => 'In Transit',
            'gate_in' => 'Gate In',
            'gate_out' => 'Gate Out',
            'empty_return' => 'Empty Return',
            'other' => 'Other',
            'investment' => 'Investment',
            'profit' => 'Profit Paid',
            'withdrawal' => 'Withdrawal',
            'salary' => 'Salary',
            'advance' => 'Advance',
            'bonus' => 'Bonus',
            default => ucwords(str_replace('_', ' ', $status)),
        };
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $label = e(status_label($status));
        return '<span class="badge badge-' . e($status) . '">' . $label . '</span>';
    }
}

if (! function_exists('log_activity')) {
    function log_activity(string $type, string $description): void
    {
        try {
            Activity::create([
                'user_id' => Auth::id(),
                'type' => $type,
                'description' => $description,
            ]);
        } catch (\Throwable $e) {
            // logging should never break the main action
        }
    }
}

if (! function_exists('next_number')) {
    function next_number(string $modelClass, string $column, string $prefix, int $pad = 4): string
    {
        $maxId = (int) $modelClass::max('id');
        return $prefix . '-' . str_pad((string) ($maxId + 1), $pad, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        try {
            return \App\Models\Setting::where('key', $key)->value('value') ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
