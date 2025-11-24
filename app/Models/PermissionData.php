<?php

namespace App\Models;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermissionData extends Model
{
    use HasFactory, Searchable;
    protected $guarded = [''];

    protected $searchable = [
        'RoleName',
        'RoleTypeName'
    ];

    public function roleIDs()
    {
        return $this->hasMany(RoleId::class);
    }

    public function Groups(): HasMany
    {
        return $this->hasMany(TargetRole::class, 'role_type_id');
    }
}
