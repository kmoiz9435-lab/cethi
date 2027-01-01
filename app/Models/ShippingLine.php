<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingLine extends Model
{
    protected $fillable = ['name', 'contact_person', 'phone', 'email', 'opening_balance', 'notes'];

    public function deposits(): HasMany
    {
        return $this->hasMany(SecurityDeposit::class);
    }

    public function portEntries(): HasMany
    {
        return $this->hasMany(PortEntry::class);
    }
}
