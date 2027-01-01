<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Investor extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'address', 'opening_balance', 'notes'];

    public function transactions(): HasMany
    {
        return $this->hasMany(InvestorTransaction::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(SecurityDeposit::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function totalByType(string $type): float
    {
        return (float) $this->transactions()->where('type', $type)->sum('amount');
    }

    public function netCapital(): float
    {
        return $this->totalByType('investment') - $this->totalByType('withdrawal');
    }
}
