<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerFeedback extends Model
{
    use HasFactory;

    protected $fillable = ['pipeline_id', 'feedback', 'rating'];

    public function pipeline()
    {
        return $this->belongsTo(Pipeline::class);
    }
    
}
