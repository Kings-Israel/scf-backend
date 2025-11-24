<?php

namespace App\Models;

use App\Models\Scopes\InteractionUserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Interaction extends Model
{
    use HasFactory;

    protected $guarded = [''];

    protected static function booted()
    {
        static::addGlobalScope(new InteractionUserScope);
    }

    /**
     * Get the pipeline that owns the Interaction
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }
}
