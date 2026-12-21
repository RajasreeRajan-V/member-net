<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalanceSheetPeriod extends Model
{
    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'opening_cash',
        'opening_bank',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date'   => 'date',
            'end_date'     => 'date',
            'opening_cash' => 'decimal:2',
            'opening_bank' => 'decimal:2',
        ];
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTotalOpeningAttribute(): float
    {
        return (float) $this->opening_cash + (float) $this->opening_bank;
    }
}
