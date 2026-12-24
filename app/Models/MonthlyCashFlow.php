<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyCashFlow extends Model
{
    protected $fillable = [
        'month', 'opening_cash', 'cash_received', 'cash_paid', 'customer_invoices', 'supplier_bills',
    ];

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    protected function casts(): array
    {
        return [
            'month' => 'date',
            'opening_cash' => 'integer',
            'cash_received' => 'integer',
            'cash_paid' => 'integer',
            'customer_invoices' => 'integer',
            'supplier_bills' => 'integer',
        ];
    }
}
