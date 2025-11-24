<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankTaxRates extends Model
{
    use HasFactory;

    protected $fillable = [
        'bank_id',
        'tax_name',
        'value',
        'account_no',
        'status'
    ];
}
