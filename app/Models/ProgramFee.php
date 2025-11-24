<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramFee extends Model
{
    use HasFactory;

    /**
     * Get the program that owns the ProgramCompanyRole
     */
    protected $fillable = [
        'program_id',
        'fee_name',
        'type',
        'value',
        'anchor_bearing_discount',
        'vendor_bearing_discount',
        'taxes',
        'dealer_bearing',
        'per_amount',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
