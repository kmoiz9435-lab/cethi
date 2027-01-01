<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Staff extends Model
{
    protected $table = 'staff';

    protected $fillable = ['user_id', 'emp_no', 'name', 'designation', 'phone', 'email', 'joining_date', 'salary', 'daily_payment', 'opening_balance', 'address', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StaffPayment::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function totalExpenses(): float
    {
        return (float) $this->expenses()->sum('amount');
    }

    public function cashGiven(): float
    {
        return (float) $this->payments()->whereIn('type', ['daily', 'advance'])->sum('amount');
    }

    public function cashBalance(): float
    {
        return $this->cashGiven() - $this->totalExpenses();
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
