<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'expense_no', 'category', 'description', 'amount', 'expense_date',
        'job_order_id', 'staff_id', 'vehicle_id', 'payment_method', 'notes', 'created_by',
    ];

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public static function categories(): array
    {
        return [
            'Custom Expense (A/O)', 'Custom Expense (P/A)', 'Custom Expense (D/C)', 'Custom Expense (Other)',
            'Diesel', 'Port Charges', 'Shipping Line', 'Transport Fare', 'Repairs & Maintenance',
            'Loading / Unloading', 'Office', 'Utilities', 'Food', 'Misc',
        ];
    }
}
