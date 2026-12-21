<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    protected $fillable = [
        'voucher_no', 'type', 'voucher_date', 'party', 'customer_id', 'job_order_id', 'account_id', 'investor_id',
        'amount', 'payment_method', 'reference', 'description', 'remarks', 'created_by',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function types(): array
    {
        return [
            'receipt' => 'Receipt Voucher',
            'payment' => 'Payment Voucher',
            'journal' => 'Journal Voucher',
        ];
    }

    public static function typeLabel(?string $type): string
    {
        return static::types()[$type] ?? ucfirst((string) $type);
    }

    public function title(): string
    {
        return strtoupper(static::typeLabel($this->type));
    }

    public function isReceipt(): bool
    {
        return $this->type === 'receipt';
    }

    public function isPayment(): bool
    {
        return $this->type === 'payment';
    }

    public function directionLabel(): string
    {
        return match ($this->type) {
            'receipt' => 'IN (Received)',
            'payment' => 'OUT (Paid)',
            default => 'Journal',
        };
    }

    public function partyLabel(): string
    {
        return match ($this->type) {
            'receipt' => 'Received From',
            'payment' => 'Paid To',
            default => 'Account / Party',
        };
    }
}
