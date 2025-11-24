<?php

namespace App\Models;

use App\Models\Scopes\PipelineUserScope;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Pipeline extends Model
{
    use HasFactory, Searchable;

    protected $guarded = [''];

    protected $searchable = [
        'name',
        'created_at',
        'email',
        'point_of_contact',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['can_edit'];

    /**
     * Get the user that owns the Pipeline
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'pipeline_id', 'id');
    }

    public function creationDate(): HasOne
    {
        return $this->hasOne(Activity::class, 'pipeline_id', 'id');
    }

    public function closedActivities(): HasMany
    {
        return $this->hasMany(Activity::class, 'pipeline_id', 'id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Pipeline::class, 'pipeline_id', 'id');
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(UploadDocument::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(CustomerFeedback::class);
    }

    protected static function booted()
    {
        static::addGlobalScope(new PipelineUserScope);

        static::updated(function ($pipeline) {
            if ($pipeline->isDirty('stage')) {
                $initialStage = $pipeline->getOriginal('stage');
                $finalStage = $pipeline->stage;
                $timeTaken = $pipeline->updated_at->diffInDays($pipeline->getOriginal('updated_at'));

                DB::table('conversion_times')->insert([
                    'pipeline_id' => $pipeline->id,
                    'initial_stage' => $initialStage,
                    'final_stage' => $finalStage,
                    'time_taken' => $timeTaken,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function stages(): HasMany
    {
        return $this->hasMany(PipelineStage::class);
    }

    private static $stageDetails = [
        'Contact' => ['icon' => 'tabler-chart-pie-2', 'color' => 'primary', 'link' => 'contacts/Contacts'],
        'Lead' => ['icon' => 'tabler-users', 'color' => 'info', 'link' => 'leads/Leads'],
        'Opportunity' => ['icon' => 'tabler-shopping-cart', 'color' => 'error', 'link' => 'opportunity/Opportunity'],
        'Closed' => ['icon' => 'tabler-currency-dollar', 'color' => 'success', 'link' => 'closed/Closed'],
    ];

    public static function getCountByStages(): array
    {
        $formattedData = [];
        foreach (self::$stageDetails as $stage => $details) {
            $formattedData[] = [
                'title' => $stage,
                'stats' => self::where('stage', $stage)->where('status', '!=', 'cold')->count(),
                'icon' => $details['icon'],
                'color' => $details['color'],
                'link' => $details['link'],
            ];
        }

        return $formattedData;
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class, 'pipeline_id', 'id');
    }

    /**
     * Get all of the selectedProducts for the Pipeline
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function selectedProducts(): HasMany
    {
        return $this->hasMany(PipelineProduct::class);
    }

    /**
     * Get the mappedCompany associated with the Pipeline
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function mappedCompany(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    /**
     * Get the can edit attribute.
     *
     * @return boolean
     */
    public function getCanEditAttribute()
    {
        $stage = $this->stage;

        if (auth()->check()) {
            if ($stage != 'Closed' && $stage != 'Reject' && auth()->user()->hasPermissionTo('Edit ' . Str::headline($stage))) {
                return true;
            }

            return false;
        }

        return false;
    }
}
