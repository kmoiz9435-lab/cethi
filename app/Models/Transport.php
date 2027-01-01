<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transport extends Model
{
    protected $fillable = [
        'trip_no', 'transport_name', 'transport_phone', 'transport_address',
        'vehicle_id', 'job_order_id', 'driver_name', 'driver_phone',
        'from_location', 'to_location', 'trip_date', 'fare_amount', 'diesel_amount',
        'other_expense', 'opening_balance', 'status', 'notes', 'created_by',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function totalCost(): float
    {
        return (float) $this->fare_amount + (float) $this->diesel_amount + (float) $this->other_expense;
    }
}
