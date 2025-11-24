<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailTemplates extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'header',
        'name',  
        'subject',
        'product_type',
        'body',
        'footer',
        'signature',
        'status',
        'pending_action',
        'created_by'
    ];
}
