<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['name', 'company', 'phone', 'email', 'address', 'opening_balance', 'notes'];

    public function jobOrders(): HasMany
    {
        return $this->hasMany(JobOrder::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function totalBilled(): float
    {
        return (float) $this->jobOrders()->where('status', '!=', 'cancelled')->sum('total_amount');
    }

    public function totalReceived(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function balance(): float
    {
        return $this->totalBilled() - $this->totalReceived();
    }
}
