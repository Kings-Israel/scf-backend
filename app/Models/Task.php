<?php

namespace App\Models;

use App\Models\Scopes\TaskUserScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * The "booting" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope(new TaskUserScope);
    }

    /**
     * Get the user that owns the Task
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the can edit attribute
     *
     * @param  string  $value
     * @return string
     */
    public function getCanEditAttribute()
    {
        if (auth()->check() && auth()->id() == $this->user_id && auth()->user()->hasPermissionTo('Edit Tasks')) {
            return true;
        }

        return false;
    }

    /**
     * Get the can delete attribute
     *
     * @param  string  $value
     * @return string
     */
    public function getCanDeleteAttribute()
    {
        if (auth()->check() && auth()->id() == $this->user_id && auth()->user()->hasPermissionTo('Delete Tasks')) {
            return true;
        }

        return false;
    }
}
