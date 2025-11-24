<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasFactory;
    protected $guarded = [''];

    /**
     * Get all of the Cities for the City
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function Cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

}
