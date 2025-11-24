<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankProductsConfiguration extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * Get the bank that owns the BankProductsConfiguration
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }
}
