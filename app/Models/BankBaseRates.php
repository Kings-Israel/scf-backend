<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankBaseRates extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'bank_id',
        'name',
        'rate',
        'future_rate',
        'effective_date',
        'status'
    ];
}
