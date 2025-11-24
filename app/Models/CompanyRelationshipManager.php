<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyRelationshipManager extends Model
{
    use HasFactory;

    /**
     * Get the company that owns the CompanyRelationshipManager
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
