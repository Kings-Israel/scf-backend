<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Locations extends Model
{
    use HasFactory;

    // Define the table name if it's not the plural form of the model name
    protected $table = 'locations';

    // Define the fillable attributes
    protected $fillable = [
        'name',
        'status',
    ];

    // Automatically manage timestamps
    public $timestamps = true;

    // Default value for status
    protected $attributes = [
        'status' => 'active', // Default value for status
    ];

    // Optional: Define relationships if applicable (e.g., belongs to a user)
    // Assuming locations belong to a user
    public function user()
    {
        return $this->belongsTo(User::class); // assuming locations are associated with a user
    }

    // Scope for active locations
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // Accessor for formatted address (if you need this functionality)
    public function getFormattedAddressAttribute()
    {
        return "{$this->name}"; // Or add other fields for full address
    }
}
