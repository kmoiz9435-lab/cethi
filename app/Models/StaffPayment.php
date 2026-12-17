<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffPayment extends Model
{
    protected $fillable = ['staff_id', 'type', 'amount', 'pay_date', 'for_month', 'notes', 'created_by'];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
