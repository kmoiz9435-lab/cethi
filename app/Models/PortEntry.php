<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortEntry extends Model
{
    protected $fillable = [
        'entry_no', 'entry_type', 'container_no', 'shipping_line_id', 'job_order_id',
        'port_name', 'entry_date', 'charges', 'description', 'created_by',
    ];

    public function shippingLine(): BelongsTo
    {
        return $this->belongsTo(ShippingLine::class);
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }
}
