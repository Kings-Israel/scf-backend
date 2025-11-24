<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankDocument extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name', 'requires_expiry_date'];

    /**
     * Get the bank that owns the BankDocument
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * Get the productType that owns the BankDocument
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProgramType::class, 'product_type_id', 'id');
    }

    /**
     * Get the productCode that owns the BankDocument
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function productCode(): BelongsTo
    {
        return $this->belongsTo(ProgramCode::class, 'product_code_id', 'id');
    }
}
