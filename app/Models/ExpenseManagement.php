<?php

namespace App\Models;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseManagement extends Model
{
    use HasFactory, Searchable;
    protected $guarded = [''];

    protected $searchable = [
        'user_id',
        'type',
        'lead_name',
        'activity',
        'amount',
        'request_date',
        'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    
}
