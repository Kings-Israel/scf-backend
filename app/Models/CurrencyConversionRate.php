<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurrencyConversionRate extends Model
{
    use HasFactory;
    
    protected $fillable = ['from_currency', 'to_currency', 'rate'];

}



