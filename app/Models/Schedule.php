<?php

namespace App\Models;

use App\Models\Scopes\ScheduleUserScope;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    use HasFactory, Searchable;
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [''];

    protected $searchable = [
        'pipeline_id',
        'title',
        'start',
        'end',
        'allDay',
        'url',
        'calendar',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'allDay' => 'boolean',
        'extendedProps' => 'array',
        // 'start' => 'date:D-m-Y',
        // 'end' => 'date:D-m-Y',
        'guests' => 'array',
    ];

    /**
     * Get the url
     *
     * @param  string  $value
     * @return string
     */
    public function getUrlAttribute($value)
    {
        if ($value) {
            return $value;
        }

        return '';
    }

    protected static function booted()
    {
        static::addGlobalScope(new ScheduleUserScope);
    }

    /**
     * Get the pipeline that owns the Schedule
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }
}
