<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AdminBankConfigurations extends Model
{
    use HasFactory;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * Get the bank user manual
     *
     * @param  string  $value
     * @return string
     */
    public function getBankUserManualAttribute($value)
    {
        if ($value) {
            return config('app.url') .'/'. Storage::url($value);
        }

        return NULL;
    }

    public function getAnchorUserManualAttribute($value)
    {
        if ($value) {
            return config('app.url') .'/'. Storage::url($value);
        }

        return NULL;
    }

    public function getVendorUserManualAttribute($value)
    {
        if ($value) {
            return config('app.url') .'/'. Storage::url($value);
        }

        return NULL;
    }

    public function getDealerUserManualAttribute($value)
    {
        if ($value) {
            return config('app.url') .'/'. Storage::url($value);
        }

        return NULL;
    }
}
