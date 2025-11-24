<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PipelineStage extends Model
{
    use HasFactory;

    protected $table = "pipeline_stages"; 
    protected $guarded = [];

    protected $casts = [
        'entered_at' => 'datetime',
    ];

    public function pipeline()
    {
        return $this->belongsTo(Pipeline::class);
    }
}
