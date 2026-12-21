<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = [
        'code', 'account_category_id', 'title', 'type', 'opening_balance', 'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(AccountCategory::class, 'account_category_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AccountHistory::class);
    }

    public function typeLabel(): string
    {
        return ucfirst($this->type);
    }

    public function currentBalance(float $in = 0, float $out = 0): float
    {
        return (float) $this->opening_balance + $in - $out;
    }
}
