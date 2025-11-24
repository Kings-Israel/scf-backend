<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyChange extends Model
{
    use HasFactory;
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
      'changes' => 'array'
    ];

    /**
     * Get the user that owns the CompanyChange
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the company that owns the CompanyChange
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    
}
