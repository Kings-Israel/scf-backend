<?php

namespace App\Models;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reimbursement extends Model
{
    use HasFactory, Searchable;
    protected $guarded = [''];

    protected $table = 'reimbursement';

    protected $searchable = [
        'user_id',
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
