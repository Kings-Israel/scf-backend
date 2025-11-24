<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserCurrentBank extends Model
{
    use HasFactory;

    /**
     * Get the user that owns the UserCurrentBank
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the bank that owns the UserCurrentBank
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }
}
