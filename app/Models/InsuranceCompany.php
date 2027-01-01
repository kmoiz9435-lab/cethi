<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceCompany extends Model
{
    protected $fillable = [
        'name', 'contact_person', 'phone', 'email', 'default_commission_pct', 'payment_account', 'opening_balance', 'notes',
    ];

    protected $casts = [
        'default_commission_pct' => 'decimal:2',
    ];
}
