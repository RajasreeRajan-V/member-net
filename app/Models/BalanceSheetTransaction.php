<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalanceSheetTransaction extends Model
{
    public const INCOME_CATEGORIES = [
        'Scheme Fees',
        'Other Fees',
        'Membership Fees',
        'Monthly Fees',
        'Fundraising',
        'Event Fees',
        'App Payments',
        'Other Income',
    ];

    public const EXPENSE_CATEGORIES = [
        'Maintenance',
        'Events',
        'Utilities',
        'Cleaning',
        'Stationery',
        'Salary / Honorarium',
        'Charity / Welfare',
        'Administrative',
        'Others',
    ];

    public const TRANSFER_CATEGORIES = [
        'Bank Deposit',
        'Bank Withdrawal',
        'Internal Transfer',
    ];

    protected $fillable = [
        'unit_id',
        'transaction_date',
        'type',
        'category',
        'description',
        'amount',
        'book_type',
        'transfer_direction',
        'payment_method',
        'reference_number',
        'party_name',
        'is_app_payment',
        'is_manual',
        'source_type',
        'source_id',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount'           => 'decimal:2',
            'is_app_payment'   => 'boolean',
            'is_manual'        => 'boolean',
        ];
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
