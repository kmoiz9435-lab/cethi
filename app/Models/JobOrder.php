<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobOrder extends Model
{
    protected $fillable = [
        'order_no', 'customer_id', 'consignee_name', 'marka', 'consignee_phone', 'border_agent', 'description',
        'bl_no', 'igm_no', 'index_no', 'container_no', 'no_of_packages', 'free_days', 'document_received_date',
        'vessel_name', 'vessel_eta', 'release_order_status', 'release_order_date',
        'gd_no', 'gd_date', 'gd_weight', 'gd_status', 'gd_remarks',
        'commodity', 'assessable_value', 'insurance', 'insurance_commission_percent', 'insurance_commission_amount', 'duty', 'insurance_company',
        'do_status', 'do_payment_amount', 'do_payment_date',
        'size', 'qty', 'rate', 'total_amount', 'custom_expense', 'custom_expense_ao', 'custom_expense_pa', 'custom_expense_dc', 'custom_expense_other',
        'status', 'order_date', 'delivery_date', 'return_date', 'notes', 'bill_data', 'lifting_letter_data', 'created_by',
    ];

    protected $casts = [
        'bill_data' => 'array',
        'lifting_letter_data' => 'array',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(SecurityDeposit::class);
    }

    public function transports(): HasMany
    {
        return $this->hasMany(Transport::class);
    }

    public function portEntries(): HasMany
    {
        return $this->hasMany(PortEntry::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function transportCost(): float
    {
        return (float) $this->transports()->where('status', '!=', 'cancelled')
            ->selectRaw('COALESCE(SUM(fare_amount + diesel_amount + other_expense), 0) as total')->value('total');
    }

    public function portCost(): float
    {
        return (float) $this->portEntries()->sum('charges');
    }

    public function expenseCost(): float
    {
        return (float) $this->expenses()->sum('amount');
    }

    public function totalCost(): float
    {
        return $this->transportCost() + $this->portCost() + $this->expenseCost();
    }

    public function profit(): float
    {
        if ($this->status === 'cancelled') {
            return 0;
        }
        return (float) $this->total_amount - $this->totalCost();
    }

    public static function statusCounts(): array
    {
        $counts = static::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->all();
        return [
            'completed' => (int) ($counts['completed'] ?? 0),
            'in_progress' => (int) ($counts['in_progress'] ?? 0),
            'pending' => (int) ($counts['pending'] ?? 0),
            'cancelled' => (int) ($counts['cancelled'] ?? 0),
        ];
    }
}
