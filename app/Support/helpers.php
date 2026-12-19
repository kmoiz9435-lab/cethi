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
        $icons = [
            'completed' => '<polyline points="20 6 9 17 4 12"/>',
            'in_progress' => '<circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor" stroke="none"/>',
            'pending' => '<circle cx="12" cy="12" r="9"/><polyline points="12 7.5 12 12 15 14"/>',
            'cancelled' => '<line x1="6.5" y1="6.5" x2="17.5" y2="17.5"/><line x1="17.5" y1="6.5" x2="6.5" y2="17.5"/>',
        ];
        $icon = isset($icons[$status])
            ? '<svg class="badge-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$status] . '</svg>'
            : '';
        return '<span class="badge badge-' . e($status) . '">' . $icon . $label . '</span>';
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

if (! function_exists('amount_in_words')) {
    function amount_in_words($amount): string
    {
        $amount = round((float) $amount, 2);
        $rupees = (int) floor($amount);
        $paisa = (int) round(($amount - $rupees) * 100);

        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $twoDigits = function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }
            return trim($tens[intdiv($n, 10)] . ' ' . $ones[$n % 10]);
        };
        $threeDigits = function (int $n) use ($ones, $twoDigits): string {
            $parts = [];
            $hundreds = intdiv($n, 100);
            $rest = $n % 100;
            if ($hundreds > 0) {
                $parts[] = $ones[$hundreds] . ' Hundred';
            }
            if ($rest > 0) {
                $parts[] = $twoDigits($rest);
            }
            return implode(' ', $parts);
        };

        $parts = [];
        $crore = intdiv($rupees, 10000000);
        $rupees %= 10000000;
        $lakh = intdiv($rupees, 100000);
        $rupees %= 100000;
        $thousand = intdiv($rupees, 1000);
        $rest = $rupees % 1000;

        if ($crore > 0) {
            $parts[] = $threeDigits($crore) . ' Crore';
        }
        if ($lakh > 0) {
            $parts[] = $twoDigits($lakh) . ' Lakh';
        }
        if ($thousand > 0) {
            $parts[] = $twoDigits($thousand) . ' Thousand';
        }
        if ($rest > 0) {
            $parts[] = $threeDigits($rest);
        }

        $words = ($parts ? implode(' ', $parts) : 'Zero') . ' Rupees';
        if ($paisa > 0) {
            $words .= ' and ' . $twoDigits($paisa) . ' Paisa';
        }
        return $words . ' Only';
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
