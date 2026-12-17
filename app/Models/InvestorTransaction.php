<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestorTransaction extends Model
{
    protected $fillable = ['investor_id', 'type', 'amount', 'txn_date', 'method', 'notes', 'created_by'];

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }
}
