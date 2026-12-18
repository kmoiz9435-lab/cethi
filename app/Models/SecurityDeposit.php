<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityDeposit extends Model
{
    protected $fillable = [
        'deposit_no', 'shipping_line_id', 'job_order_id', 'container_no', 'container_size',
        'deposit_amount', 'deposit_date', 'paid_by', 'investor_id', 'investor_commission_pct', 'investor_commission_amount',
        'free_days', 'detention_rate_per_day',
        'status', 'empty_return_date', 'detention_days', 'detention_amount',
        'application_sent_at', 'application_note',
        'refund_amount', 'refund_collected_by', 'refund_date', 'deduction_reason', 'remarks', 'created_by',
    ];

    public function shippingLine(): BelongsTo
    {
        return $this->belongsTo(ShippingLine::class);
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['refunded', 'partial', 'deducted'], true);
    }

    public function outstanding(): float
    {
        if ($this->isPending()) {
            return (float) $this->deposit_amount;
        }
        if ($this->status === 'partial') {
            return max(0, (float) $this->deposit_amount - (float) $this->refund_amount);
        }
        return 0.0;
    }

    public function deduction(): float
    {
        if (! $this->isClosed()) {
            return 0.0;
        }
        return max(0, (float) $this->deposit_amount - (float) $this->refund_amount);
    }

    /**
     * Outstanding + recovered + deducted totals for a query.
     */
    public static function totals(): array
    {
        $all = static::all();
        $deposited = $all->sum('deposit_amount');
        $refunded = $all->sum('refund_amount');
        $outstanding = $all->sum(fn ($d) => $d->outstanding());
        $deducted = $all->sum(fn ($d) => $d->deduction());
        return [
            'deposited' => (float) $deposited,
            'refunded' => (float) $refunded,
            'outstanding' => (float) $outstanding,
            'deducted' => (float) $deducted,
            'pending_count' => $all->filter(fn ($d) => ! $d->isClosed())->count(),
            'total_count' => $all->count(),
        ];
    }
}
