<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentRecord extends Model
{
    public const UNPAID = 'Unpaid';

    public const PAID = 'Paid';

    protected $fillable = ['type', 'party_name', 'reference_number', 'amount_paise', 'due_date'];

    protected $casts = ['amount_paise' => 'integer', 'due_date' => 'immutable_date'];
}
