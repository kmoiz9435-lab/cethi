<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $fillable = ['vehicle_no', 'type', 'model', 'ownership', 'owner_name', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function transports(): HasMany
    {
        return $this->hasMany(Transport::class);
    }
}
