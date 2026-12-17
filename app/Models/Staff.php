<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Staff extends Model
{
    protected $table = 'staff';

    protected $fillable = ['emp_no', 'name', 'designation', 'phone', 'email', 'joining_date', 'salary', 'address', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function payments(): HasMany
    {
        return $this->hasMany(StaffPayment::class);
    }

    public function totalPaid(?string $type = null): float
    {
        $q = $this->payments();
        if ($type) {
            $q->where('type', $type);
        }
        return (float) $q->sum('amount');
    }
}
