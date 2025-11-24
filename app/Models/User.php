<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'password_expiry' => 'datetime',
    ];

    /**
     * Get the avatar
     *
     * @param  string  $value
     * @return string
     */
    public function getAvatarAttribute($value)
    {
        if ($value) {
            return config('app.url').'/storage/avatars/'.$value;
        }

        return 'https://lms.amaniaccess.com/assets/images/amani-logo.png';
    }

    /**
     * The banks that belong to the User
     */
    public function banks(): BelongsToMany
    {
        return $this->belongsToMany(Bank::class, 'bank_users', 'user_id', 'bank_id');
    }

    public function bankUsers(): HasMany
    {
        return $this->hasMany(BankUser::class);
    }

    public function bank_Users()
    {
        return $this->hasMany(BankUser::class, 'user_id');
    }

    public function changes()
    {
        return $this->hasMany(UserChange::class);
    }

    /**
     * Get all of the tasks for the User
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Get the emailConfiguration associated with the User
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function emailConfiguration(): HasOne
    {
        return $this->hasOne(EmailConfiguration::class);
    }

    /**
     * Get all of the pipelines for the User
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function pipelines(): HasMany
    {
        return $this->hasMany(Pipeline::class, 'created_by', 'id');
    }

    /**
     * The companies that belong to the User
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_users', 'user_id', 'company_id');
    }
}
