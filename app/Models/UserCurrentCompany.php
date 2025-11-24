<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCurrentCompany extends Model
{
    use HasFactory;

    /**
     * Get the user that owns the UserCurrentCompany
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the company that owns the UserCurrentCompany
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
